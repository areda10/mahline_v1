# Audit d'implémentation — orchestration des états de gestion PCSC

Date : 20 décembre 2026
Branche : feature/Marketplace

## Ajout

- PcscManagementStatementsService orchestre les calculateurs VA, EBE/IBE et résultat de classe 8.
- Il impose un modèle explicite normal/simplifié et retourne les calculs séparés avec leurs détails.
- Il ne crée aucune écriture, n'infère pas de mapping de compte à partir de préfixes et ne transforme pas de balance en états réglementaires.

## Audit de sécurité comptable et limites corrigées

1. **Risque de double comptage parent/enfant** : les calculateurs VA et EBE/IBE existants rejettent les soldes simultanés parent et descendant; l'orchestrateur les réutilise sans agréger une seconde fois.
2. **Risque de mélange des modèles** : le modèle est validé en entrée et chaque résultat est contrôlé avant retour. Les listes de comptes restent gérées par les calculateurs spécialisés.
3. **Risque de faux état réglementaire** : les rubriques classe 8 sont fournies explicitement. Aucun mapping non validé ni dérivation par préfixe n'est inventé.
4. **Risque de mutation** : calcul pur; aucune écriture, mise à jour de journal ou clôture automatique.
5. **Limite majeure identifiée** : ce service n'est pas encore un CPC, bilan, tableau de financement ou ETIC réglementaire. Les mappings explicites versionnés et validés vers les lignes de ces états sont encore nécessaires. Les sources PCSC du dépôt portent un statut global NON VALIDÉ POUR LA PRODUCTION; cette implémentation ne contourne pas ce verrou.

## Validation

Tests unitaires dédiés ajoutés pour les deux modèles, l'orchestration VA/EBE/IBE/classe 8 et le rejet d'un modèle inconnu. Exécution locale à effectuer par le développeur.
