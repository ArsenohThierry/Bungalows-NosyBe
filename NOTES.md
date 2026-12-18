# Notes du binôme

**Binôme :** Prénom NOM (A) et Prénom NOM (B)
**Groupe / classe :**

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | | |
| 2 | | |
| 3 | | |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).
Validation.php : Verification 

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | | | | |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. arrivée1 < départ2 ET départ1 > arrivée2
2. La dsiponibilite accepte le meme jour car si un client part le matin , un autre peut arriver plus tard le meme jour 
3. non applicable (R9) : la remise de fidelite n'existe pas pour ce sejour car sa condition n est juste pas remplie et non cumulable (R10) veut dire que 2 ou plusieurs remises se chevauchent et on garde la plus forte 
4. la taxe est 28.000 Ar car elle est comptee sur les 7 premieres nuits seulement  : 2000Ar x 2 adultes  x 7 nuits 

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
1. Unknown Class ... / oublie de metrre use / ajout de use au debut du fichier
2. 