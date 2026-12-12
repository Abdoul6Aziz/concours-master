-- OPTIONNEL : contenu d'EXEMPLE pour tester. Ce ne sont PAS des sujets officiels.
create or replace function seed_addq(c uuid, m uuid, e text, x text, multi boolean, opts text[], good int[]) returns void language plpgsql as $$
declare q uuid; i int;
begin
  insert into questions(concours_id, matiere_id, enonce, explication, multiple, officiel, publie) values (c, m, e, x, multi, false, true) returning id into q;
  for i in 1..array_length(opts, 1) loop
    insert into options(question_id, texte, is_correct) values (q, opts[i], (i - 1) = any(good));
  end loop;
end $$;

do $$
declare c uuid; m uuid; ch uuid;
begin
  insert into concours(nom, domaine, description, publie) values ('Exemple – Réseaux et sécurité (non officiel)', 'Informatique', 'Série d''exemple pour tester la plateforme. Ce n''est pas un sujet officiel.', true) returning id into c;
  insert into matieres(concours_id, nom) values (c, 'Réseaux et sécurité') returning id into m;
  perform seed_addq(c, m, 'Quel type d''attaque permet à un attaquant de connaître à l''avance l''identifiant de session d''un utilisateur cible, en le lui imposant ?', 'Dans la fixation de session, l''attaquant impose à la victime un identifiant de session qu''il connaît déjà.', false, array['Attaque XSS par réflexion','Attaque par force brute','Attaque par fixation de session','Attaque par injection SQL'], array[2]);
  perform seed_addq(c, m, 'Pour diminuer le temps d''exécution d''une sauvegarde, vous réalisez une sauvegarde :', 'L''incrémentielle ne copie que les données modifiées depuis la dernière sauvegarde : c''est la plus rapide.', false, array['Complète','Incrémentielle','Différentielle','Miroir'], array[1]);
  perform seed_addq(c, m, 'Quel protocole attribue automatiquement une adresse IP aux machines d''un réseau ?', 'DHCP distribue automatiquement adresse IP, masque, passerelle et DNS.', false, array['DNS','DHCP','FTP','SNMP'], array[1]);
  perform seed_addq(c, m, 'Quel est le port par défaut du protocole HTTPS ?', 'HTTPS utilise le port TCP 443 (HTTP utilise le 80).', false, array['80','443','21','25'], array[1]);
  perform seed_addq(c, m, 'À quelle couche du modèle OSI fonctionne principalement un routeur ?', 'Le routeur travaille à la couche 3 (Réseau) : il achemine les paquets selon les adresses IP.', false, array['Liaison de données','Réseau','Transport','Session'], array[1]);
  perform seed_addq(c, m, 'Quel masque de sous-réseau correspond à la notation /24 ?', '/24 signifie 24 bits à 1 : 255.255.255.0.', false, array['255.255.0.0','255.255.255.0','255.255.255.128','255.0.0.0'], array[1]);
  perform seed_addq(c, m, 'Parmi les protocoles suivants, lesquels sont des protocoles de routage ?', 'OSPF, RIP et EIGRP sont des protocoles de routage. HTTP est un protocole applicatif.', true, array['OSPF','RIP','HTTP','EIGRP'], array[0,1,3]);
  perform seed_addq(c, m, 'Quelle attaque vise à rendre un service indisponible en le saturant de requêtes provenant de nombreuses machines ?', 'Le DDoS (déni de service distribué) sature la cible avec un trafic issu de nombreuses sources.', false, array['Phishing','DDoS','Sniffing','Spoofing'], array[1]);
  perform seed_addq(c, m, 'Lequel de ces algorithmes est un algorithme de chiffrement asymétrique ?', 'RSA utilise une paire de clés publique/privée. AES et DES sont symétriques, MD5 est une fonction de hachage.', false, array['AES','RSA','DES','MD5'], array[1]);
  perform seed_addq(c, m, 'Quel équipement permet de segmenter les domaines de collision dans un réseau Ethernet ?', 'Le commutateur (switch) isole chaque port dans son propre domaine de collision, contrairement au concentrateur (hub).', false, array['Concentrateur (hub)','Commutateur (switch)','Répéteur','Câble croisé'], array[1]);

  insert into chapitres(matiere_id, titre, position) values (m, 'Le modèle OSI', 1) returning id into ch;
  insert into lecons(chapitre_id, titre, contenu, position, publie) values (ch, 'Les 7 couches du modèle OSI', E'# Le modèle OSI\n\nLe modèle OSI décrit la communication réseau en **7 couches**, de la plus proche du matériel à la plus proche de l''utilisateur.\n\n1. Physique : transmission des bits (câbles, signaux)\n2. Liaison de données : trames, adresses MAC (switch)\n3. Réseau : adresses IP et routage (routeur)\n4. Transport : TCP et UDP, ports\n5. Session : ouverture et maintien des échanges\n6. Présentation : format, chiffrement, compression\n7. Application : HTTP, DNS, DHCP, FTP…\n\n## À retenir\n\n- Un routeur travaille à la couche **3**.\n- Un switch travaille à la couche **2**.\n- HTTPS utilise le port **443**.', 1, true);
end $$;
drop function seed_addq(uuid, uuid, text, text, boolean, text[], int[]);
