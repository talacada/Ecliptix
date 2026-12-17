# Achievement states

```mermaid
stateDiagram-v2
    [*] --> Locked
    Locked --> Unlocked : trigger [current >= target]
    Unlocked --> Claimed : claim
    Claimed --> [*]
```
