# TP S3 : la cantine Tsara Sakafo

**Travail en binôme · Flight PHP + SQLite · une seule page, des règles de gestion à ajouter**

---

## 1. Présentation

La cantine **Tsara Sakafo**, à Antananarivo, sert des repas à des groupes : une école, une association, un atelier, une famille qui prépare une cérémonie. Le groupe choisit un menu, un nombre de couverts par jour et une période de quelques jours.

Un petit site existe déjà. Il n'a qu'**une seule page** : un formulaire de réservation et la liste des réservations. La page s'affiche, mais aucune règle n'est appliquée : le bouton « Réserver » envoie le formulaire vers une adresse qui n'existe pas encore.

**Votre travail** : modifier ce projet de départ pour ajouter les règles de gestion **R1 à R8**, en deux niveaux, puis livrer le résultat sur un dépôt Git public.

| Niveau | Thème | Règles |
|---|---|---|
| 1 | Valider les saisies et vérifier la disponibilité | R1, R2, R3, R4 |
| 2 | Calculer le prix, puis annuler avec remboursement | R5, R6, R7, R8 |
| Bonus facultatif | Une règle de plus | B1 |

---

## 2. Mise en route

1. Décompressez le kit `cantine-tp-s3.zip`, puis ouvrez un terminal dans le dossier obtenu.
2. Installez les dépendances : `composer install`
3. Créez la base avec les données de démonstration : `php bin/init-db.php`
4. Lancez le site : `composer start`, puis ouvrez <http://localhost:8000>
5. Créez le dépôt public et poussez le projet : suivez pas à pas `AIDE-GIT.md`.

Le fichier `NOTES.md` contient un aide-mémoire (Flight, PDO, dates) et l'espace pour vos réponses.

| Fichier ou dossier | Rôle |
|---|---|
| `public/index.php` | Les routes Flight. Pour l'instant : seulement `GET /`. |
| `views/accueil.php` | La page unique (formulaire + liste). Déjà prête. |
| `src/Database.php` | Connexion à la base SQLite. Déjà prête. |
| `schema.sql`, `seed.sql` | Les tables et les données de démonstration. |
| `bin/init-db.php` | Recrée la base. À relancer pour repartir des données d'origine. |
| `modeles/` | Modèles de journaux à copier dans `journal/`. |
| `journal/` | Vos journaux (un par personne). |

---

## 3. Règles communes à tout le sujet

- **L'argent est en nombres entiers**, en Ariary (Ar). Aucun nombre à virgule. Une division se fait en **division entière** (`intdiv` en PHP).
- **La date du jour est un paramètre.** Le formulaire contient un champ « Date du jour », rempli avec `2026-03-02` : c'est la date de tous les jeux d'essai. Le code ne doit **jamais** lire l'horloge du serveur (`date()`, `time()`, `new DateTime()` sans argument).
- **Une annulation change le statut**, elle ne supprime rien : la ligne reste dans la table avec `statut = 'annulee'`.
- **Les champs du formulaire sont en texte libre**, pour que vous puissiez essayer des valeurs fausses (« abc », « 10/04/2026 »...). Le contrôle se fait donc dans votre code PHP.
- **Un refus n'enregistre rien.** Il affiche un message d'erreur qui commence par le **numéro de la règle** (par exemple « R3 : ... »).
- **Ordre des contrôles** : R1, puis R2, puis R3, puis R4. Le premier refus s'affiche seul.
- **Affichage du résultat** : la vue reçoit les variables `$message` et `$type` (`'succes'` ou `'erreur'`) et les affiche en haut de page. Après une action, réaffichez la page avec `Flight::render('accueil', [...])`, comme le fait la route `GET /`.

### Les données

**Table `menus`**

| code | libellé | prix d'un couvert |
|---|---|---|
| `classique` | riz, légumes et laoka | 3 000 Ar |
| `zebu` | riz et romazava de zébu | 4 500 Ar |

**Table `reservations`** : `id`, `client`, `menu`, `couverts` (par jour), `date_debut`, `date_fin`, `montant`, `statut` (`confirmee` ou `annulee`), `date_reservation` (la date du jour au moment de la réservation), `date_annulation`, `remboursement`.

La cuisine peut servir au plus **120 couverts par jour**.

### Lire les jeux d'essai

Chaque jeu d'essai donne une **entrée** et un **résultat attendu**. Pour chaque cas :

1. remplissez le formulaire avec l'entrée (la date du jour reste `2026-03-02`, sauf indication contraire) ;
2. comparez le résultat de votre page avec la dernière colonne ;
3. notez le numéro du cas dans votre journal quand il est vérifié.

Les cas ne s'influencent pas entre eux : on peut les passer dans n'importe quel ordre. Pour repartir d'une base propre, relancez `php bin/init-db.php`.

---

## 4. Niveau 1 : valider et vérifier la disponibilité

### Message du client

> Bonjour, je suis Hanta, la responsable de la cantine. Chaque semaine, je reçois des demandes par téléphone et je les écris sur un cahier. Il y a des erreurs : des noms oubliés, des dates impossibles, des jours où je promets plus de repas que la cuisine ne peut en servir. Je voudrais que le site refuse les mauvaises demandes avant de les enregistrer. Merci !

### Travail demandé

Créez la route `POST /reserver` qui :

1. lit les champs du formulaire ;
2. contrôle les règles **R1, R2, R3, R4**, dans cet ordre ;
3. si tout est correct, enregistre la réservation avec `statut = 'confirmee'`, `date_reservation` = la date du jour reçue, et **`montant = 0`** pour l'instant (le prix arrive au niveau 2) ;
4. réaffiche la page avec un message de succès ou d'erreur.

### Les règles

**R1 · Saisies correctes**

- Le **nom du client**, une fois les espaces du début et de la fin enlevés, compte de 1 à 40 caractères.
- Le nombre de **couverts par jour** est un entier de 1 à 50. Sont refusés : `0`, `51`, `abc`, `12,5`.
- Le **menu** existe dans la table `menus`.

*Exemple : « Rakoto », 20 couverts, menu classique → valide. Cas limites : 50 couverts accepté, 51 refusé.*

**R2 · Dates correctes**

- Les deux dates sont au format `AAAA-MM-JJ` et existent vraiment (le `2026-02-30` n'existe pas).
- La date de fin n'est pas avant la date de début. Même jour = une réservation d'un jour.
- La durée est d'au plus **5 jours**, premier et dernier jour compris.

*Exemple : du 2026-04-27 au 2026-05-01, c'est 5 jours : accepté. Du 2026-04-10 au 2026-04-15, c'est 6 jours : refusé.*

**R3 · Délai de préparation**

Le premier jour doit tomber **au moins 2 jours après la date du jour**.

*Exemple avec la date du jour 2026-03-02 : début le 2026-03-04 → accepté ; début le 2026-03-03 → refusé.*

**R4 · Disponibilité**

Pour **chaque jour** de la période demandée :

> couverts déjà réservés ce jour-là + couverts demandés ≤ 120

- « Déjà réservés ce jour-là » = la somme des couverts des réservations **confirmées** dont la période contient ce jour.
- Un seul jour en dépassement suffit pour refuser toute la demande.
- Les réservations **annulées ne comptent pas**.

*Exemple avec les données de démonstration : le 2026-03-11, le Collège Andohalo (80 couverts) et l'Association Fihavanana (30 couverts) ont réservé, soit 110 couverts. Il reste 10 places : 10 couverts demandés → accepté (110 + 10 = 120) ; 11 couverts → refusé (121).*

### Jeux d'essai du niveau 1

Date du jour : `2026-03-02` pour tous les cas.

| N° | Cas | Entrée | Résultat attendu |
|---|---|---|---|
| N1-01 | R1 · Nom absent | client « » (champ laissé vide) ; menu classique ; couverts « 20 » ; du « 2026-04-10 » au « 2026-04-10 » | Refusé — R1 |
| N1-02 | R1 · Nom fait seulement d'espaces | client « trois espaces » ; menu classique ; couverts « 20 » ; du « 2026-04-10 » au « 2026-04-10 » | Refusé — R1 |
| N1-03 | R1 · Nom de 41 lettres | client « la lettre a répétée 41 fois » ; menu classique ; couverts « 20 » ; du « 2026-04-10 » au « 2026-04-10 » | Refusé — R1 |
| N1-04 | R1 · Couverts à zéro | client « Rakoto » ; menu classique ; couverts « 0 » ; du « 2026-04-10 » au « 2026-04-10 » | Refusé — R1 |
| N1-05 | R1 · Trop de couverts | client « Rakoto » ; menu classique ; couverts « 51 » ; du « 2026-04-10 » au « 2026-04-10 » | Refusé — R1 |
| N1-06 | R1 · Couverts non numérique | client « Rakoto » ; menu classique ; couverts « abc » ; du « 2026-04-10 » au « 2026-04-10 » | Refusé — R1 |
| N1-07 | R1 · Couverts avec virgule | client « Rakoto » ; menu classique ; couverts « 12,5 » ; du « 2026-04-10 » au « 2026-04-10 » | Refusé — R1 |
| N1-08 | R1 · Menu inconnu | client « Rakoto » ; menu poulet ; couverts « 20 » ; du « 2026-04-10 » au « 2026-04-10 » | Refusé — R1 |
| N1-09 | R1 · Limite haute : 50 couverts | client « Rakoto » ; menu classique ; couverts « 50 » ; du « 2026-04-20 » au « 2026-04-20 » | Accepté |
| N1-10 | R2 · Fin avant le début | client « Rakoto » ; menu classique ; couverts « 20 » ; du « 2026-04-12 » au « 2026-04-11 » | Refusé — R2 |
| N1-11 | R2 · Date qui n'existe pas | client « Rakoto » ; menu classique ; couverts « 20 » ; du « 2026-02-30 » au « 2026-02-30 » | Refusé — R2 |
| N1-12 | R2 · Mauvais format de date | client « Rakoto » ; menu classique ; couverts « 20 » ; du « 10/04/2026 » au « 10/04/2026 » | Refusé — R2 |
| N1-13 | R2 · Six jours de suite | client « Rakoto » ; menu classique ; couverts « 20 » ; du « 2026-04-10 » au « 2026-04-15 » | Refusé — R2 |
| N1-14 | R2 · Limite : cinq jours de suite | client « Rakoto » ; menu classique ; couverts « 20 » ; du « 2026-04-27 » au « 2026-05-01 » | Accepté |
| N1-15 | R3 · Début le jour même | client « Rakoto » ; menu classique ; couverts « 20 » ; du « 2026-03-02 » au « 2026-03-02 » | Refusé — R3 |
| N1-16 | R3 · Début demain | client « Rakoto » ; menu classique ; couverts « 20 » ; du « 2026-03-03 » au « 2026-03-03 » | Refusé — R3 |
| N1-17 | R3 · Limite : début dans 2 jours | client « Rakoto » ; menu classique ; couverts « 20 » ; du « 2026-03-04 » au « 2026-03-04 » | Accepté |
| N1-18 | R4 · Dernier couvert disponible (110 + 10 = 120) | client « Rakoto » ; menu classique ; couverts « 10 » ; du « 2026-03-11 » au « 2026-03-11 » | Accepté |
| N1-19 | R4 · Un couvert de trop (110 + 11 = 121) | client « Rakoto » ; menu classique ; couverts « 11 » ; du « 2026-03-11 » au « 2026-03-11 » | Refusé — R4 |
| N1-20 | R4 · Période de 3 jours, un jour juste complet | client « Rakoto » ; menu classique ; couverts « 10 » ; du « 2026-03-12 » au « 2026-03-14 » | Accepté |
| N1-21 | R4 · Période de 3 jours, un jour dépassé | client « Rakoto » ; menu classique ; couverts « 11 » ; du « 2026-03-12 » au « 2026-03-14 » | Refusé — R4 |
| N1-22 | R4 · Réservation annulée non comptée (80 + 40 = 120) | client « Rakoto » ; menu classique ; couverts « 40 » ; du « 2026-03-10 » au « 2026-03-10 » | Accepté |
| N1-23 | R4 · Période qui recouvre plusieurs réservations | client « Rakoto » ; menu classique ; couverts « 11 » ; du « 2026-03-08 » au « 2026-03-12 » | Refusé — R4 |
| N1-24 | R4 · Période sans aucune autre réservation | client « Rakoto » ; menu classique ; couverts « 50 » ; du « 2026-03-20 » au « 2026-03-22 » | Accepté |

### Questions de réflexion (niveau 1)

Répondez en quelques phrases dans `NOTES.md`.

1. Les champs du formulaire sont en texte libre. Pourquoi ne pas compter seulement sur les contrôles du navigateur (champ « nombre », champ « date ») ?
2. Une réservation annulée ne doit jamais compter dans la disponibilité. Dans votre code, à quel endroit cette règle est-elle appliquée ? Que verrait Mme Hanta si on l'oubliait ?
3. Pourquoi vérifier les règles dans un ordre fixe ? Donnez un exemple de saisie qui viole deux règles à la fois, et indiquez laquelle s'affiche.

### Répartition du binôme (niveau 1)

| Tâche | Contenu | Responsable | Relecture croisée |
|---|---|---|---|
| T1 | Route `POST /reserver` : lecture du formulaire, enregistrement avec montant 0, message de résultat | A | B |
| T2 | R1 et R2 : validation des saisies et des dates | A | B |
| T3 | R3 et R4 : délai et disponibilité | B | A |
| T4 | Jeux d'essai du niveau 1 : A teste le code de B, B teste le code de A. Réponses aux questions. | A et B | |

*Conseil : B n'a pas besoin d'attendre T1. B peut écrire dès le début le calcul des couverts déjà réservés un jour donné, dans un fichier à part, puis faire `git pull` quand A a poussé T1. Un fichier par tâche limite les conflits.*

**Fin du niveau 1** : poser l'étiquette `niveau-1` sur le dernier commit du niveau (voir `AIDE-GIT.md`).

---

## 5. Niveau 2 : calculer le prix et annuler

### Message du client

> Merci, les refus fonctionnent bien ! Maintenant, je voudrais que le site calcule le prix, comme je le fais à la calculette. Pour les demandes faites au dernier moment, je majore le prix de 10 %. Pour les gros groupes, je fais une remise de 10 %. Je ne veux pas de petite monnaie : j'arrondis toujours à la centaine d'Ariary. Et quand un client annule, je le rembourse selon le temps qui reste avant son premier repas.

### Travail demandé

1. **Calcul du montant** : à l'enregistrement, remplacez le `montant = 0` par le montant calculé avec **R5, R6, R7**. Le message de succès affiche le montant.
2. **Annulation** : créez la route `POST /annuler/@id` qui applique **R8**. Les boutons « Annuler » de la page l'appellent déjà.

### Les règles de prix

Notations : **repas** = couverts par jour × nombre de jours. **Écart** = nombre de jours entre la date du jour et le premier jour de la réservation.

Le calcul suit toujours cet ordre : **base → majoration → remise → arrondi**.

**R5 · Prix de base et majoration express**

- Prix de base = repas × prix du couvert (table `menus`).
- Si l'écart est de **2 à 4 jours** (préparation express), on ajoute **10 %** du prix de base.
- Si l'écart est de 5 jours ou plus : aucune majoration.

**R6 · Remise grand groupe**

Si **repas ≥ 100**, on retire **10 %** du montant obtenu après la majoration (R5).

**R7 · Arrondi**

Le montant final est arrondi à la **centaine d'Ariary supérieure**. Un montant déjà rond ne change pas.

Tous les prix sont des multiples de 500 : un calcul de 10 % en division entière tombe toujours juste. Seul l'arrondi final peut changer le montant.

**Exemple complet** (zébu, 21 couverts par jour, du 2026-03-04 au 2026-03-08, date du jour 2026-03-02) :

| Étape | Calcul | Résultat |
|---|---|---|
| Repas | 21 couverts × 5 jours | 105 |
| Base (R5) | 105 repas × 4 500 Ar | 472 500 Ar |
| Écart | du 2026-03-02 au 2026-03-04 = 2 jours → majoration express | + 47 250 Ar |
| Après majoration | | 519 750 Ar |
| Remise (R6) | 105 repas ≥ 100 → remise de 10 % | − 51 975 Ar |
| Après remise | | 467 775 Ar |
| Arrondi (R7) | centaine supérieure | **467 800 Ar** |

### Jeux d'essai : prix

Date du jour : `2026-03-02` pour tous les cas.

| N° | Cas | Entrée | Résultat attendu |
|---|---|---|---|
| N2-01 | R5 · Prix de base, menu classique | client « Rakoto » ; menu classique ; couverts « 20 » ; du « 2026-04-10 » au « 2026-04-10 » | Accepté — montant 60 000 Ar |
| N2-02 | R5 · Menu zébu sur 2 jours | client « Rakoto » ; menu zebu ; couverts « 10 » ; du « 2026-04-13 » au « 2026-04-14 » | Accepté — montant 90 000 Ar |
| N2-03 | R5 · Début dans 5 jours : pas de majoration | client « Rakoto » ; menu classique ; couverts « 10 » ; du « 2026-03-07 » au « 2026-03-07 » | Accepté — montant 30 000 Ar |
| N2-04 | R5 · Début dans 4 jours : majoration | client « Rakoto » ; menu classique ; couverts « 10 » ; du « 2026-03-06 » au « 2026-03-06 » | Accepté — montant 33 000 Ar |
| N2-05 | R5 + R7 · Majoration puis arrondi (zébu, 1 couvert) | client « Rakoto » ; menu zebu ; couverts « 1 » ; du « 2026-03-05 » au « 2026-03-05 » | Accepté — montant 5 000 Ar |
| N2-06 | R6 · 99 repas : pas de remise | client « Rakoto » ; menu classique ; couverts « 33 » ; du « 2026-05-05 » au « 2026-05-07 » | Accepté — montant 297 000 Ar |
| N2-07 | R6 · 100 repas : remise | client « Rakoto » ; menu classique ; couverts « 25 » ; du « 2026-05-12 » au « 2026-05-15 » | Accepté — montant 270 000 Ar |
| N2-08 | R6 + R7 · Remise puis arrondi (zébu, 105 repas) | client « Rakoto » ; menu zebu ; couverts « 21 » ; du « 2026-05-18 » au « 2026-05-22 » | Accepté — montant 425 300 Ar |
| N2-09 | R5 + R6 + R7 · Majoration, remise et arrondi (zébu, 105 repas) | client « Rakoto » ; menu zebu ; couverts « 21 » ; du « 2026-03-04 » au « 2026-03-08 » | Accepté — montant 467 800 Ar |

### La règle d'annulation

**R8 · Annulation avec remboursement**

Pour annuler une réservation, on indique son numéro et la date du jour. L'écart est le nombre de jours entre la date du jour et le **premier jour** de la réservation.

| Écart | Remboursement |
|---|---|
| 7 jours ou plus | 100 % du montant |
| de 3 à 6 jours | 50 % du montant |
| de 0 à 2 jours | 0 % |
| négatif (la réservation a déjà commencé) | annulation **refusée** |

- Sont aussi refusées : une réservation **déjà annulée** et un numéro **inconnu**.
- Une annulation acceptée met `statut = 'annulee'`, `date_annulation` = la date du jour et `remboursement` = montant × pourcentage ÷ 100 (division entière). Le montant d'origine reste enregistré.
- Une réservation annulée libère ses places pour R4.

*Exemple avec les données de démonstration : la réservation n° 1 (Collège Andohalo) a un montant de 648 000 Ar et commence le 2026-03-10. Annulée le 2026-03-02, l'écart est de 8 jours : remboursement de 100 %, soit 648 000 Ar.*

### Jeux d'essai : annulation

Chaque numéro de réservation ne peut être annulé qu'une fois : relancez `php bin/init-db.php` pour rejouer un cas. Le cas N2-14 utilise une autre date du jour, indiquée dans l'entrée.

| N° | Cas | Entrée | Résultat attendu |
|---|---|---|---|
| N2-10 | R8 · 8 jours avant le début | annuler la réservation n° 1 ; date du jour « 2026-03-02 » | Accepté — remboursement 648 000 Ar (100 %) |
| N2-11 | R8 · Limite : 7 jours avant le début | annuler la réservation n° 6 ; date du jour « 2026-03-02 » | Accepté — remboursement 120 000 Ar (100 %) |
| N2-12 | R8 · 6 jours avant le début | annuler la réservation n° 7 ; date du jour « 2026-03-02 » | Accepté — remboursement 30 000 Ar (50 %) |
| N2-13 | R8 · Limite : 3 jours avant le début | annuler la réservation n° 8 ; date du jour « 2026-03-02 » | Accepté — remboursement 27 000 Ar (50 %) |
| N2-14 | R8 · 5 jours avant le début (date du jour 2026-03-06) | annuler la réservation n° 2 ; date du jour « 2026-03-06 » | Accepté — remboursement 202 500 Ar (50 %) |
| N2-15 | R8 · Limite : 2 jours avant le début | annuler la réservation n° 3 ; date du jour « 2026-03-02 » | Accepté — remboursement 0 Ar (0 %) |
| N2-16 | R8 · Le jour du début | annuler la réservation n° 9 ; date du jour « 2026-03-02 » | Accepté — remboursement 0 Ar (0 %) |
| N2-17 | R8 · Réservation déjà commencée | annuler la réservation n° 5 ; date du jour « 2026-03-02 » | Refusé — R8 |
| N2-18 | R8 · Réservation déjà annulée | annuler la réservation n° 4 ; date du jour « 2026-03-02 » | Refusé — R8 |
| N2-19 | R8 · Numéro de réservation inconnu | annuler la réservation n° 99 ; date du jour « 2026-03-02 » | Refusé — R8 |

### Questions de réflexion (niveau 2)

Répondez en quelques phrases dans `NOTES.md`.

1. Pourquoi garde-t-on l'argent en entiers (Ariary) plutôt qu'en nombres à virgule ? Cherchez dans PHP le résultat de `0.1 + 0.2 == 0.3` et expliquez.
2. Pourquoi marquer la réservation « annulée » plutôt que de supprimer la ligne ? Citez deux informations qu'on perdrait avec une suppression.
3. Pourquoi passer la date du jour en paramètre plutôt que de lire l'horloge du serveur ? Donnez deux avantages pour les tests.

### Répartition du binôme (niveau 2)

| Tâche | Contenu | Responsable | Relecture croisée |
|---|---|---|---|
| T5 | R5, R6, R7 : calcul du montant (une fonction à part), enregistrement et message | B | A |
| T6 | Route `POST /annuler/@id` et règle R8 | A | B |
| T7 | Jeux d'essai du niveau 2 : chacun teste le code de l'autre. Réponses aux questions. | A et B | |
| T8 | Journaux, étiquette `niveau-2`, vérification du dépôt en ligne | A et B | |

**Fin du niveau 2** : poser l'étiquette `niveau-2` sur le dernier commit du niveau.

---

## 6. Bonus facultatif : la règle B1

À faire seulement si le niveau 2 est terminé et vérifié.

> Hanta : « Un même client ne doit pas avoir deux réservations confirmées qui se chevauchent. »

**B1 · Pas de chevauchement pour un même client**

- Le contrôle se fait **après R4**. Le refus affiche « B1 ».
- Deux périodes se chevauchent si elles ont au moins un jour en commun.
- Le nom est comparé sans tenir compte des majuscules et des minuscules.
- Les réservations annulées ne bloquent pas.

| N° | Cas | Entrée | Résultat attendu |
|---|---|---|---|
| B1-01 | B1 · Même client, périodes qui se chevauchent (un jour en commun) | client « Famille Randria » ; menu classique ; couverts « 5 » ; du « 2026-03-08 » au « 2026-03-09 » | Refusé — B1 |
| B1-02 | B1 · Majuscules et minuscules ne changent rien | client « atelier SOA » ; menu classique ; couverts « 5 » ; du « 2026-03-08 » au « 2026-03-08 » | Refusé — B1 |
| B1-03 | B1 · Même client, périodes qui ne se touchent pas | client « Famille Randria » ; menu classique ; couverts « 1 » ; du « 2026-03-15 » au « 2026-03-16 » | Accepté |
| B1-04 | B1 · Ancienne réservation annulée : pas de blocage | client « Lycée Ambohijatovo » ; menu classique ; couverts « 5 » ; du « 2026-03-16 » au « 2026-03-16 » | Accepté |

---

## 7. Livraison

1. **Dépôt public** sur GitHub ou GitLab.com, nommé `cantine-s3-<nom1>-<nom2>`.
2. **Premier commit** : « Projet de départ », avec les fichiers du kit, sans modification.
3. **Un commit par tâche** (T1 à T8). Le message commence par le numéro de la tâche : `T3 : disponibilité R4`. Chacun fait ses commits avec son propre nom.
4. **Étiquettes** `niveau-1` et `niveau-2`, poussées sur le dépôt en ligne.
5. **Journaux**, dans le dossier `journal/`, **un journal par personne**, nommé avec le numéro d'étudiant :
   - `journal/journal-ETU<numéro>.md` : date, tâche, hash de commit, jeu d'essai vérifié, relecture croisée ;
   - `journal/journal-ia-ETU<numéro>.md` : outil, demande, réponse gardée, modifiée ou rejetée, vérification, hash.

   Copiez les modèles du dossier `modeles/`.
6. **`NOTES.md`** : noms, numéros d'étudiant, réponses aux questions de réflexion.
7. Transmettez l'adresse du dépôt selon la consigne donnée en séance.

Le dépôt est **public** : n'y mettez aucun mot de passe, aucun jeton, aucune donnée personnelle réelle.

---

## 8. Intelligence artificielle

L'IA est **autorisée à condition de la déclarer** dans votre journal IA : l'outil, la demande, la réponse (gardée, modifiée ou rejetée), la vérification faite et le hash du commit.

- Chaque étudiant doit pouvoir **expliquer et modifier son code en séance**. Une question orale peut porter sur n'importe quelle ligne de votre dépôt.
- La notation **récompense la vérification et l'esprit critique** : tester une réponse de l'IA, repérer une erreur, la corriger ou la rejeter vaut plus qu'une réponse copiée telle quelle.
- Un **usage non déclaré** de l'IA est sanctionné par une **note négative**.
- Si vous n'avez pas utilisé d'IA, écrivez-le dans votre journal IA.

---

## 9. Points de vigilance

- Utilisez des **requêtes préparées** (`prepare` et `execute`) : jamais de variable collée dans le texte SQL.
- Ne modifiez pas `schema.sql` ni `seed.sql` : sinon vos résultats ne correspondront plus aux jeux d'essai.
- Aucun nombre à virgule pour l'argent, aucun `round()` sur des flottants.
- Aucune lecture de l'horloge : la date du jour vient du formulaire.
- Les dossiers `vendor/` et les fichiers `data/*.db` ne vont **pas** dans Git (le fichier `.gitignore` s'en charge).
- Faites `git pull` avant de commencer une tâche et `git push` après chaque commit.
- Relisez le code de votre binôme avant de le déclarer terminé : notez la relecture dans votre journal.
- Chacun doit comprendre tout le projet, pas seulement sa partie.
