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

## Tester l'API

Une fois le serveur démarré, la doccumentation de l'API est accessible à l'adresse suivante :

**http://localhost:8000/api/doc**

