create extension if not exists pgcrypto;
create type role_t as enum ('etudiant','admin','editeur');
create table profiles(id uuid primary key references auth.users on delete cascade, pseudo text unique, role role_t not null default 'etudiant', created_at timestamptz default now());
create table concours(id uuid primary key default gen_random_uuid(), nom text not null, domaine text, description text, conditions text, publie boolean default false);
create table matieres(id uuid primary key default gen_random_uuid(), concours_id uuid references concours on delete cascade, nom text not null);
create table questions(id uuid primary key default gen_random_uuid(), concours_id uuid references concours on delete cascade, matiere_id uuid references matieres on delete set null, enonce text not null, explication text, multiple boolean default false, difficulte smallint default 1 check (difficulte between 1 and 3), officiel boolean default false, publie boolean default false);
create table options(id uuid primary key default gen_random_uuid(), question_id uuid references questions on delete cascade, texte text not null, is_correct boolean not null default false);
create table attempts(id uuid primary key default gen_random_uuid(), user_id uuid references auth.users on delete cascade, concours_id uuid references concours, mode text check (mode in ('apprentissage','entrainement','examen')), score int, total int, duree_s int, created_at timestamptz default now());
create table attempt_answers(attempt_id uuid references attempts on delete cascade, question_id uuid references questions, selected uuid[], correct boolean, primary key(attempt_id,question_id));

create function is_staff() returns boolean language sql stable security definer as $$ select exists(select 1 from profiles where id=auth.uid() and role in ('admin','editeur')) $$;
create function handle_new_user() returns trigger language plpgsql security definer as $$ begin insert into profiles(id,pseudo) values(new.id, coalesce(new.raw_user_meta_data->>'pseudo','candidat_'||substr(new.id::text,1,6))); return new; end $$;
create trigger on_signup after insert on auth.users for each row execute function handle_new_user();

-- Vue sans la bonne réponse : les étudiants ne lisent jamais options.is_correct
create view options_public as select id, question_id, texte from options;
grant select on options_public to authenticated;

alter table profiles enable row level security; alter table concours enable row level security; alter table matieres enable row level security;
alter table questions enable row level security; alter table options enable row level security; alter table attempts enable row level security; alter table attempt_answers enable row level security;
create policy p_self on profiles for select using (id=auth.uid() or is_staff());
create policy p_upd on profiles for update using (id=auth.uid()) with check (id=auth.uid() and role=(select role from profiles where id=auth.uid()));
create policy c_read on concours for select using (publie or is_staff()); create policy c_w on concours for all using (is_staff()) with check (is_staff());
create policy m_read on matieres for select using (true); create policy m_w on matieres for all using (is_staff()) with check (is_staff());
create policy q_read on questions for select using (publie or is_staff()); create policy q_w on questions for all using (is_staff()) with check (is_staff());
create policy o_w on options for all using (is_staff()) with check (is_staff());
create policy a_own on attempts for select using (user_id=auth.uid());
create policy aa_own on attempt_answers for select using (exists(select 1 from attempts a where a.id=attempt_id and a.user_id=auth.uid()));

-- Correction immédiate (mode apprentissage)
create function check_question(p_q uuid, p_sel uuid[]) returns jsonb language sql security definer as $$
 select jsonb_build_object('correct', coalesce((select array_agg(id order by id) from options where question_id=p_q and is_correct),'{}') = (select coalesce(array_agg(x order by x),'{}') from unnest(p_sel) x),
  'bonnes', coalesce((select jsonb_agg(id) from options where question_id=p_q and is_correct),'[]'), 'explication', (select explication from questions where id=p_q)) $$;

-- Notation côté serveur : le client n'envoie que ses choix
create function submit_attempt(p_concours uuid, p_mode text, p_duree int, p_answers jsonb) returns jsonb language plpgsql security definer as $$
declare aid uuid; k text; sel uuid[]; res jsonb; ok boolean; sc int:=0; tot int:=0; out jsonb:='[]';
begin
 if auth.uid() is null then raise exception 'Non authentifié'; end if;
 insert into attempts(user_id,concours_id,mode,duree_s) values(auth.uid(),p_concours,p_mode,p_duree) returning id into aid;
 for k in select jsonb_object_keys(p_answers) loop
  sel := array(select jsonb_array_elements_text(p_answers->k)::uuid);
  res := check_question(k::uuid, sel); ok := (res->>'correct')::boolean; tot:=tot+1; if ok then sc:=sc+1; end if;
  insert into attempt_answers values(aid,k::uuid,sel,ok);
  out := out || (res || jsonb_build_object('question_id',k));
 end loop;
 update attempts set score=sc,total=tot where id=aid;
 return jsonb_build_object('attempt_id',aid,'score',sc,'total',tot,'details',out);
end $$;
grant execute on function check_question, submit_attempt to authenticated;
