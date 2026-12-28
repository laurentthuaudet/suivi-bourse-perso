## ADDED Requirements

### Requirement: RG-241 Objectifs d'un ancien titre
Par exception à RG-153, les objectifs et la coche « N/A » d'un titre rattaché à une autre ligne (RG-228) SHALL être conservés, sans être affichés ni comptés, tant que dure le rattachement. Ils ne sont pas repris par la ligne, qui garde les siens. Si le rattachement est annulé, l'ancien titre les retrouve et RG-153 s'applique de nouveau.

#### Scenario: Rattachement puis annulation
- **WHEN** Beta, détenue, a un objectif central de 30, est rattachée à Beta Corp., puis l'utilisateur annule le rattachement
- **THEN** pendant le rattachement, la page « Objectifs de cours » n'affiche que Beta Corp., avec ses propres objectifs ; après l'annulation, Beta y retrouve son objectif central de 30
