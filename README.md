# platforms-clients-for-life

Plattform-Modul **Clients For Life**: eine Instanz pro Kundenbeziehung, erzeugt aus Vorlagen. Namespace `Platform\ClientsForLife`, Paket `martin3r/platform-clients-for-life`. Zum Gerüst siehe `LLM_GUIDE.md` und `DESIGN.md`.

## Funktionen

| Bereich | Inhalt |
|---|---|
| Instanzen | Kundenbeziehung (Status active/archived), optional an einen Kunden-Knoten (entity) gehängt |
| Vorlagen | Struktur aus Abschnitten/Feldern (z. B. Key Account); Instanzen übernehmen sie als Momentaufnahme |
| Beziehungsnetz | wer bei uns ↔ wer beim Kunden, mit Verantwortlichem je Beziehung |
| Touchpoints | geplante Kontaktpunkte; Jahresmeeting wiederkehrt automatisch alle 12 Monate, fällige sind sichtbar |
| Gesundheitscheck | vier Fragen, Verlauf; bei `attention` entsteht automatisch eine Planner-Aufgabe (Maßnahme) |

## MCP-Tools

Alle Tools laufen über `tool_registry.SEARCH(name_glob="clients-for-life.*")`; Einzelheiten zu Parametern über `tool_registry.GET(name=...)`.

| Ressource | Tools |
|---|---|
| Instanzen | `clients-for-life.clients.GET/POST/PUT/DELETE` |
| Vorlagen | `clients-for-life.templates.GET/POST/PUT/DELETE` |
| Beziehungen | `clients-for-life.relationships.GET/POST/PUT/DELETE` |
| Touchpoints | `clients-for-life.touchpoints.GET/POST/PUT/DELETE` und `.COMPLETE` |
| Gesundheitschecks | `clients-for-life.health_checks.GET/POST/DELETE` |

Typischer Ablauf für Agenten:

1. `clients.POST` (title, optional template_id) legt die Beziehung an; an den Kunden-Knoten gehängt wird sie über `organization.dimension_links.POST` (context_type `clients_for_life`).
2. `relationships.POST` trägt ein, wer bei uns und beim Kunden zuständig ist.
3. `touchpoints.POST` mit `type=annual_meeting` plant das Jahresmeeting; `touchpoints.GET only_due=true` zeigt Fälliges, `touchpoints.COMPLETE` schließt ab und legt den nächsten Termin an.
4. `health_checks.POST` (result ok|attention plus mindestens eine der vier Fragen); bei `attention` liefert die Antwort `measure_task_id`.

Hinweise:

- Löschen ist ein Soft-Delete. Eine Kundenbeziehung beendet man mit `clients.PUT status=archived`, damit die Historie sichtbar bleibt.
- Der Verantwortliche der ganzen Instanz ist `owner_user_id` (`clients.PUT`), der je Beziehung `responsible_user_id`.
- Berechtigungen laufen über das Modul `clients-for-life`; ohne Modulzugriff liefern die Tools ACCESS_DENIED.
