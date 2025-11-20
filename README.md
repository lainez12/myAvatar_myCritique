## README.md

## lien du site 
https://webinfo.iutmontp.univ-montp2.fr/~chabauda/my-avatar/my_avatar/public/

### lien du dépôt

https://gitlabinfo.iutmontp.univ-montp2.fr/symfony/my-avatar

### Un mini manuel d’utilisation : 

* Utilisateur
  * Rendez vous sur l'url http://localhost:8888/public
  * Créez vous un compte ( vous pourrez modifier vos informations par la suite )
  * Connectez vous, puis copiez le lien de votre image
* Admin
  * créez un compte admin avec la commande php console/bin user:create, suivez les instructions
  * supprimez un compte avec php console/bin user:delete login

## Récapitulatif de l’investissement de chaque membre du groupe :

#### Les commits : 

* Maelan : 21
* Will : 17
* nathan : 17
* Antonin : 17

#### Le trello : 

![image-20251028191651284](https://media.discordapp.net/attachments/1418287591673041038/1432801067812257792/Capture_decran_2025-10-28_191645.png?ex=69025f7a&is=69010dfa&hm=fadb5f697f584b92a7a6b25c963afcea93aad6cb9b27b0c1d9d9de18d9c34907&=&format=webp&quality=lossless&width=2489&height=1071)

#### Installation

Rentrez dans le containeur de Symfony, créez la base de donné & effectuer les migrations

1 : clonez le projet : `git clone git@gitlabinfo.iutmontp.univ-montp2.fr:symfony/my-avatar.git`

2 : Faire `docker compose up --build -d`

3 : entrez la commande : `docker exec -it apache_my_avatar_q5 chmod +x /var/www/html/script_init.bash`

4 : et enfin cette commande : `docker exec -it apache_my_avatar_q5 /var/www/html/script_init.bash`

5 : et finalement créez votre utilisateur admin avec  `docker exec -it apache_my_avatar_q5 php bin/console user:create`

6 : félicitation ! vous pouvez vous rendre sur http://localhost:8888/public :)