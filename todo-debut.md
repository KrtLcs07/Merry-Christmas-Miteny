# Application de 
Application web qui peux generer des codes barre (ou QR) unique associer chacun à clé dans la base (sorte de clé d'acces ou token)

## Technologie 
-

## Module principale
### Module admin : gestion principal et generation des codes
- login (user mot de passe)
- base utile:
  - table clé (code) : id, code, date creation, ETU associer (par defaut null, crypter dans la base), idVendeur (Null au debut aussi), date de vente(null au debut)
  - table utilisateur : id, username, nom, promotion (nullable), role (admin, vendeur)
- interface de generation de code :
  - formuaire :
    - nombre de code à generer 
    - bouton creer 
  - dans le back :
    - apres avoir appyuer sur creer :
      - apreçu simple reduit des code creer (image) et clé associer avec
      - apparition du bouton valider
    - apres avoir appyuer sur valider :
      - insertion dans la base des codes generer.
      - apparition du bouton telecharger qui donne un fichier zip qui contient tous les codes qui viennent d'etre generer de nombreux png
- interface de scan de code :
  - acces à l'appareil photo de l'appareil afin de scanner un code generer avant
  - apres le scan, l'app montre la clé correspondant, le vendeur qui l'a vendu, un bouton voir etu
    - apres avoir appyuer sur voir ETU, securité à 5 bloc :
      - interface successive avec l'insertion de 5 mot de passe qui doit tous etre vrai (5 personne different), à l'ouverture de l'app si pas encore de mot de passe, demander l'ajout, 5 mdp sans modification, chaque mot de passe aura un propriétaire pour savoir lequel inser actuellement.
      - afficher seulement si les 5 mot de passe correct
- liste des codes :
  - liste trier par date de generation avec filtre deja vendu ou non et toujours avec le meme bouton telecharger, ETU associer n'est pas visible depuis cette interface si deja present
- CRUD utilisateur
- configuration reinitialiser ou definir de mot de passe de securité à 3 verrou, demande un text  qu'on va generer qui permettra de reinitialiser le mot de passe en cas d'oubli (à voir, parce que mdp normalement pas oublié ), code pour reinitialisation par defaut le mot de passe, ajoute interface pour le modifier ensuite : "idealy aime faire caca", utiliser aussi pour les test
- Dashbord :
  - nombre d'utilisateur
  - nombre de code gener
  - nombre de code vendu et non vendu
  - ...

### Module vendeur
- login 
- ecran d'acceuil (dashbord) :
  - nom de l'utilisateur connecté
  - vente du jour
  - un bouton vendre un code 
- interface vente de code :
  - bouton scanner code 
  - apres avoir scanner code :
    - un formulaire pour recevoir l'etu s'affiche
    - bouton valider puis enregistrer pour un confiramtion à 2 tour
  - dans le back :
    - update ce code pour mettre l'ETU et le vendeur et date de vente et marquer comme vendu

## Regle principale
- L'ETU associer à un code doit obligatoirement etre crypté
- Tous les mdp sont cryptés
- il est impossible de savoir l'ETU associer à un code apres vente
- on peux voir l'etu associer à un code seulement apres les 5 codes principalement
- pas de creation de code d'encodage ou cryptage manuel, utilise des bibliotehque existant

## En resumé 
l'application doit etre capable de generer des codes (QR ou barre) qu'on va vendre ensuite, il impossible de s'avoir qui acheter quel code apres sauf apres insertion de 5 mot de passes

## Attendu 
- application fonctionnel
- script de base pour pouvoir lancer l'application et initialisé l'app
- readme assez detaillé pour demarrer ou reinitiliser certain partie de l'app

## plateform
- admin principalement sur pc navigateur
- le vendeur plutot plus sur mobile mais dispo pc aussi, peux etre juste simple web mobile
