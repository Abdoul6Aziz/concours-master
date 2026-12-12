-- 002 : à exécuter APRÈS 001. Sécurité, cours, fiches PDF, classement, assistant.

-- ========== 1. Cours : Concours > Matière > Chapitre > Leçon ==========
create table if not exists chapitres(id uuid primary key default gen_random_uuid(), matiere_id uuid not null references matieres on delete cascade, titre text not null, position int not null default 0);
create table if not exists lecons(id uuid primary key default gen_random_uuid(), chapitre_id uuid not null references chapitres on delete cascade, titre text not null, contenu text not null default '', position int not null default 0, publie boolean not null default false);

-- ========== 2. Fiches PDF ==========
create table if not exists fiches(id uuid primary key default gen_random_uuid(), concours_id uuid references concours on delete cascade, titre text not null, fichier_path text not null, publie boolean not null default false, created_at timestamptz default now());

-- ========== 3. Journal de l'assistant (quota) ==========
create table if not exists assistant_log(id uuid primary key default gen_random_uuid(), user_id uuid not null references auth.users on delete cascade, created_at timestamptz default now());

alter table chapitres enable row level security; alter table lecons enable row level security;
alter table fiches enable row level security; alter table assistant_log enable row level security;
drop policy if exists ch_read on chapitres; drop policy if exists ch_w on chapitres;
drop policy if exists l_read on lecons; drop policy if exists l_w on lecons;
drop policy if exists f_read on fiches; drop policy if exists f_w on fiches;
drop policy if exists al_own on assistant_log;
create policy ch_read on chapitres for select using (true);
create policy ch_w on chapitres for all using (is_staff()) with check (is_staff());
create policy l_read on lecons for select using (publie or is_staff());
create policy l_w on lecons for all using (is_staff()) with check (is_staff());
create policy f_read on fiches for select using (publie or is_staff());
create policy f_w on fiches for all using (is_staff()) with check (is_staff());
create policy al_own on assistant_log for select using (user_id = auth.uid());

-- Stockage privé des PDF (lecture : utilisateurs connectés, écriture : staff)
insert into storage.buckets(id, name, public) values ('fiches', 'fiches', false) on conflict (id) do nothing;
drop policy if exists fiches_read on storage.objects; drop policy if exists fiches_staff on storage.objects;
create policy fiches_read on storage.objects for select to authenticated using (bucket_id = 'fiches');
create policy fiches_staff on storage.objects for all to authenticated using (bucket_id = 'fiches' and public.is_staff()) with check (bucket_id = 'fiches' and public.is_staff());

-- ========== 4. Les étudiants ne voient que les options des questions publiées ==========
create or replace view options_public as
  select o.id, o.question_id, o.texte from options o join questions q on q.id = o.question_id where q.publie or is_staff();
grant select on options_public to authenticated;

-- ========== 5. Correction durcie ==========
create or replace function check_question(p_q uuid, p_sel uuid[]) returns jsonb language plpgsql security definer set search_path = public as $$
declare bonnes uuid[]; ok boolean;
begin
  if auth.uid() is null then raise exception 'Non authentifié'; end if;
  if not exists(select 1 from questions where id = p_q and (publie or is_staff())) then return null; end if;
  select coalesce(array_agg(id order by id), '{}'::uuid[]) into bonnes from options where question_id = p_q and is_correct;
  ok := cardinality(bonnes) > 0 and bonnes = coalesce((select array_agg(distinct x order by x) from unnest(p_sel) x), '{}'::uuid[]);
  return jsonb_build_object('correct', ok, 'bonnes', to_jsonb(bonnes), 'explication', (select explication from questions where id = p_q));
end $$;

-- ========== 6. Notation : TOUTES les questions comptent (y compris sans réponse) ==========
create or replace function submit_attempt(p_concours uuid, p_mode text, p_duree int, p_answers jsonb) returns jsonb language plpgsql security definer set search_path = public as $$
declare aid uuid; k text; sel uuid[]; res jsonb; ok boolean; sc int := 0; tot int := 0; det jsonb := '[]'::jsonb; n int;
begin
  if auth.uid() is null then raise exception 'Non authentifié'; end if;
  if p_mode not in ('apprentissage','entrainement','examen') then raise exception 'Mode invalide'; end if;
  if jsonb_typeof(p_answers) <> 'object' then raise exception 'Réponses invalides'; end if;
  select count(*) into n from jsonb_object_keys(p_answers);
  if n = 0 or n > 100 then raise exception 'Nombre de questions invalide'; end if;
  insert into attempts(user_id, concours_id, mode, duree_s) values (auth.uid(), p_concours, p_mode, greatest(0, least(coalesce(p_duree, 0), 86400))) returning id into aid;
  for k in select jsonb_object_keys(p_answers) loop
    if not exists(select 1 from questions where id = k::uuid and concours_id = p_concours and publie) then raise exception 'Question invalide'; end if;
    sel := array(select jsonb_array_elements_text(p_answers -> k)::uuid);
    res := check_question(k::uuid, sel);
    ok := coalesce((res ->> 'correct')::boolean, false); tot := tot + 1; if ok then sc := sc + 1; end if;
    insert into attempt_answers(attempt_id, question_id, selected, correct) values (aid, k::uuid, sel, ok);
    det := det || (res || jsonb_build_object('question_id', k));
  end loop;
  update attempts set score = sc, total = tot where id = aid;
  return jsonb_build_object('attempt_id', aid, 'score', sc, 'total', tot, 'details', det);
end $$;

-- ========== 7. Classement (pseudo + moyenne, tentatives d'au moins 5 questions) ==========
create or replace function get_classement(p_concours uuid default null)
returns table(pseudo text, tentatives bigint, moyenne numeric, questions bigint) language sql stable security definer set search_path = public as $$
  select p.pseudo, count(*), round(avg(a.score::numeric * 100 / a.total), 1), sum(a.total)::bigint
  from attempts a join profiles p on p.id = a.user_id
  where a.total >= 5 and a.mode in ('entrainement','examen') and (p_concours is null or a.concours_id = p_concours)
  group by p.id, p.pseudo order by 3 desc, 4 desc limit 50 $$;

-- ========== 8. Quota de l'assistant : 20 messages / 24 h ==========
create or replace function assistant_quota() returns boolean language plpgsql security definer set search_path = public as $$
begin
  if auth.uid() is null then return false; end if;
  if (select count(*) from assistant_log where user_id = auth.uid() and created_at > now() - interval '1 day') >= 20 then return false; end if;
  insert into assistant_log(user_id) values (auth.uid()); return true;
end $$;

-- ========== 9. Droits : jamais pour anon ==========
revoke execute on function check_question(uuid, uuid[]), submit_attempt(uuid, text, int, jsonb), get_classement(uuid), assistant_quota() from public, anon;
grant execute on function check_question(uuid, uuid[]), submit_attempt(uuid, text, int, jsonb), get_classement(uuid), assistant_quota() to authenticated;
