# Aide Git : créer le dépôt, pousser, cloner

Cette page explique, pas à pas, le travail Git du binôme. Gardez-la ouverte pendant tout le TP.

Vocabulaire : un **dépôt** est le dossier suivi par Git. Un **commit** est une photo du projet à un moment donné. **Pousser** (`push`) envoie vos commits vers le dépôt en ligne. **Tirer** (`pull`) récupère ceux de votre binôme. **Cloner** copie un dépôt en ligne sur votre ordinateur.

---

## Étape 0 : préparer Git (chacun, une seule fois)

```bash
git --version
git config --global user.name "Prénom Nom"
git config --global user.email "votre.adresse@exemple.com"
```

Le nom donné ici apparaît à côté de chacun de vos commits : c'est ainsi que l'enseignant voit qui a fait quoi.

---

## Étape 1 : l'étudiant A crée le dépôt en ligne

1. Connectez-vous à **GitHub** ou à **GitLab.com**.
2. Créez un nouveau dépôt :
   - nom : `cantine-s3-<nom1>-<nom2>` ;
   - visibilité : **Public** ;
   - **ne cochez pas** « Add a README » (le dépôt doit être vide).
3. Copiez l'adresse du dépôt, de la forme `https://github.com/<compte>/cantine-s3-....git`.
4. Ajoutez l'étudiant B comme collaborateur :
   - GitHub : *Settings* → *Collaborators* → *Add people* ;
   - GitLab : *Manage* → *Members* → *Invite members*, rôle **Developer**.

   L'étudiant B accepte l'invitation reçue par e-mail.

---

## Étape 2 : l'étudiant A envoie le projet de départ

Dans le dossier du kit décompressé :

```bash
git init
git add .
git commit -m "Projet de départ"
git branch -M main
git remote add origin https://github.com/<compte>/cantine-s3-....git
git push -u origin main
```

Au moment du `push`, GitHub ne demande plus le mot de passe du compte. Deux possibilités :

- sous Windows, une fenêtre du navigateur s'ouvre : connectez-vous, c'est fini ;
- sinon, créez un **jeton d'accès personnel** (GitHub : *Settings* → *Developer settings* → *Personal access tokens*, droit `repo`) et collez-le à la place du mot de passe.

Ne copiez jamais un jeton dans un fichier du projet : le dépôt est public.

Ouvrez l'adresse du dépôt dans le navigateur : vous devez voir les fichiers du kit.

---

## Étape 3 : l'étudiant B clone le dépôt

```bash
git clone https://github.com/<compte>/cantine-s3-....git
cd cantine-s3-....
composer install
php bin/init-db.php
composer start
```

Le dossier `vendor/` et la base `data/cantine.db` ne sont pas dans Git : chaque ordinateur les recrée avec ces deux commandes.

---

## Étape 4 : le rythme de travail pour chaque tâche

Répétez ces cinq gestes pour **chaque tâche** (T1, T2...) :

```bash
git pull                                  # 1. récupérer le travail de l'autre
# ... vous modifiez le code et vous testez dans le navigateur ...
git status                                # 2. voir les fichiers modifiés
git add .                                 # 3. préparer le commit
git commit -m "T2 : validation R1 et R2"  # 4. un commit par tâche, le message commence par le numéro
git push                                  # 5. envoyer
```

Si un jeu d'essai échoue, corrigez puis faites un nouveau commit : plusieurs commits pour une même tâche sont acceptés, mais il en faut au moins un par tâche.

---

## Étape 5 : noter le hash d'un commit pour le journal

```bash
git log --oneline
```

Chaque ligne commence par le **hash** du commit, par exemple `a3f9c21`. Recopiez les 7 premiers caractères dans votre journal, sur la ligne de la tâche.

Astuce : faites d'abord le commit de la tâche, puis écrivez le hash dans le journal. La modification du journal fera un autre commit (par exemple « Journal T2 »).

---

## Étape 6 : poser les étiquettes

À la fin du niveau 1, sur le dernier commit du niveau :

```bash
git tag niveau-1
git push origin niveau-1
```

À la fin du niveau 2 :

```bash
git tag niveau-2
git push origin niveau-2
```

Vérifiez en ligne : sur GitHub, le menu des branches affiche l'onglet *Tags* ; sur GitLab, *Code* → *Tags*.

---

## Quand le push est refusé

Message : `rejected ... fetch first` ou `Updates were rejected`.
Cause : votre binôme a poussé avant vous. Solution :

```bash
git pull
git push
```

## Quand Git annonce un conflit

Vous avez modifié, l'un et l'autre, les mêmes lignes d'un même fichier. Git écrit dans le fichier :

```
<<<<<<< HEAD
votre version
=======
la version de votre binôme
>>>>>>> a3f9c21
```

1. Ouvrez le fichier, **parlez avec votre binôme** et décidez quelle version garder (ou gardez les deux).
2. Supprimez les trois lignes de marqueurs (`<<<<<<<`, `=======`, `>>>>>>>`).
3. Testez la page dans le navigateur.
4. Enregistrez :

```bash
git add .
git commit -m "Résolution du conflit"
git push
```

Pour éviter les conflits : un fichier par tâche, et prévenez votre binôme avant de modifier `public/index.php`.

---

## Commandes utiles

| Commande | Rôle |
|---|---|
| `git status` | voir l'état du dossier |
| `git log --oneline` | voir les commits |
| `git diff` | voir les modifications non enregistrées |
| `git pull` | récupérer les commits du binôme |
| `git push` | envoyer vos commits |

## Vérification finale du dépôt en ligne

Ouvrez le dépôt dans une **fenêtre de navigation privée** (sans être connecté) :

- le dépôt s'affiche, donc il est bien public ;
- le premier commit s'appelle « Projet de départ » ;
- les commits des deux étudiants apparaissent ;
- les étiquettes `niveau-1` et `niveau-2` existent ;
- le dossier `journal/` contient quatre fichiers : deux journaux par personne.
