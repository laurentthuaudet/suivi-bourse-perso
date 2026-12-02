# Besoin

Exprimé par le donneur d'ordre le 02/12/2026, pendant le cadrage de `confirmer-par-boite-de-dialogue` (round 1) :

> Et pour les imports il faudra rajouter la possibilité de rajouter plusieurs fichiers à importer d'un coup.

Puis, en précision spontanée le même jour :

> l'import de plusieurs fichiers, dans un changement séparé

## Réponses du donneur d'ordre

### Round 1 (2026-12-02)

- Q1 (un fichier refusé parmi plusieurs, que faire des autres) : « Ne rien importer (Recommandé) »
- Q2 (ordre de traitement des fichiers) : « Du plus ancien au plus récent (Recommandé) ». L'option précisait : d'après l'opération la plus récente de chaque fichier.

### Round 2 (2026-12-02)

- Q3 (deux fichiers ayant la même date d'opération la plus récente, lequel traiter en premier) : « Le plus long historique (Recommandé) ». L'option précisait : celui qui remonte le plus loin dans le temps, puis par nom de fichier.
- Essai de charge unique écrivant jusqu'à 150 000 opérations fictives dans `app_test_navigateur`, puis les supprimant : « Oui, dans cette base (Recommandé) ». L'option précisait : `app` et `app_test` non touchées, aucune base supprimée ni recréée.
- Couper le journal et le profilage SQL de Doctrine dans `config/packages/doctrine.yaml` : « Non, garder ». L'option précisait : conception à revoir par le lead-tech, et les limites de l'envoi pourraient devoir baisser.
- Ajouter à `CLAUDE.md` une ligne sur les prérequis PHP : « Oui, une ligne (Recommandé) »

### Validation de la proposition (2026-12-02)

- « Je valide »
