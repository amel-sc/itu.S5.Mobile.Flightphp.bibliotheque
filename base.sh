#!/bin/bash

echo "Suppression de l'ancienne base..."
rm -f bibliotheque.sqlite

echo "Création du schéma..."
sqlite3 bibliotheque.sqlite < database/schema.sql

if [ $? -ne 0 ]; then
    echo "Erreur lors de la création du schéma."
    exit 1
fi

echo "Insertion des données..."
sqlite3 bibliotheque.sqlite < database/seed.sql

if [ $? -ne 0 ]; then
    echo "Erreur lors de l'insertion des données."
    exit 1
fi

echo "Base de données recréée avec succès !"