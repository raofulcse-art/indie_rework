# Team business rules

Status: Accepted for the current team-creation slice; remaining team rules are Draft

## BR-TEAM-001 — Team creation

An eligible authenticated player with the global `create team` permission may
create a team. The creator becomes an owner in the `team_staff` table in the same
successful operation.

A player is not eligible to create a team when either of the following is true:

- The player has a membership record in `team_staff`.
- The player's `team_players` record has `membership_status = active`.

Released or transferred player memberships do not, by themselves, prevent team
creation. Multiple-team creation, ownership transfer, and leaving a team are
future features.

## BR-TEAM-002 — Required ownership

A team must always have at least one active owner. The final owner cannot leave, be
removed, or be demoted until another owner is appointed.

## BR-TEAM-003 — Staff uniqueness

A user may hold only one active staff membership record for a given team.

## BR-TEAM-004 — Team name uniqueness

Team names are unique after trimming and comparing case-insensitively. The
database unique constraint remains the final protection for exact duplicates.

## BR-TEAM-005 — Staff authority

Owners may manage owners and managers. Manager capabilities must be explicitly
listed in the authorization matrix and enforced through policies.

## Open questions

- Can a team have multiple owners?
- Can managers invite other managers?
- Should deleted teams be restorable, and by whom?
- May a user own or manage multiple teams?
