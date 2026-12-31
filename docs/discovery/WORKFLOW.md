# How it works

![Discovery workflow](workflow.png)

The picture is drawn from this diagram. Change both together.

```mermaid
flowchart TB
    subgraph IN["1. Invite"]
        A["Contact form<br/>(when auto-invite is on)"] --> L["Lead in Luminii"]
        B["Staff: New invitation<br/>WhatsApp, LinkedIn, call, referral"] --> L
        L --> I["Personal link<br/>works for 14 days"]
        C["Staff: existing client"] --> I
        I --> E["Invitation email,<br/>or staff copy the link"]
    end
    subgraph CL["2. Client answers"]
        E --> Q["Questions follow the answers<br/>and save automatically"]
        E -. "not finished" .-> R["Reminders after<br/>2 and 5 days"]
        R -.-> Q
        R -. "day 14" .-> X["Link expires<br/>staff can send a new one"]
        Q --> V["Client checks and submits"]
    end
    subgraph AU["3. Automatic"]
        V --> P["Report: problem, figures,<br/>smallest offer, call questions"]
        V --> M["Confirmation to client<br/>Notice to ShiftTech"]
        V --> U["Lead shows Completed"]
        P -. "optional, off" .-> AI["AI analysis<br/>beside the report"]
    end
    subgraph ST["4. You decide"]
        P --> D{"Review<br/>and call"}
        D -->|Qualified| W["Lead moves to Qualified<br/>Start proposal opens a blank quote"]
        D -->|Further discovery| F["Set a follow-up date"]
        D -->|Keep in touch| K["Add notes or a follow-up date"]
        D -->|No project| N["Close the review"]
    end
```
