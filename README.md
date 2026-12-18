# EcoGarden

Projet réalisé dans le cadre de la formation **Développeur d'application PHP/Symfony** d'OpenClassrooms.

## Prérequis

Docker
Docker Compose
Composer
Symfony CLI

## Installation

1. Cloner le dépôt :

```bash
git clone https://github.com/Deneboo/EcoGarden.git
```

```bash
cd EcoGarden
```

2. Démarrer le projet :

```bash
composer start
```

3. Lancer les migrations :
 
```bash
symfony console doctrine:migration:migrate
```

4. Importer les fixtures :
   
```bash
symfony console doctrine:fixtures:load
```

## Générer un clé public et clé privé JWT

1. Générer la clé privée

```bash
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096
```

2. Générer la clé public
   
```bash
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout
```
La phrase secrète de la clé privée sera demandée.

3. Configurer la phrase secrète

Renseigner dans .env.local la même phrase secrète que celle utilisée lors de la génération de la clé privée :

```bash
JWT_PASSPHRASE=your_passphrase
```

Important :

- Ne jamais versionner private.pem.
- Ne jamais communiquer la phrase secrète.
- La clé publique peut être partagée, car elle sert uniquement à vérifier les signatures JWT.

## Configurer les variables d'environnements

Créer un fichier .env.local qu'il ne faut pas versionner, à la racine du projet afin d'y renseigner les variables nécessaires à l'environnement local.

Variables à configurer :

```bash
OPEN_WEATHER_MAP_API_KEY=your_key
XWEATHER_CLIENT_ID=your_client_id
XWEATHER_CLIENT_SECRET=your_client_secret
```

## Tester l'API

Une fois le serveur démarré, la doccumentation de l'API est accessible à l'adresse suivante :

**http://localhost:8000/api/doc**

