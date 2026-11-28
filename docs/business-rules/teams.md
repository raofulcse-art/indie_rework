# Team Business Rules

## 1. Purpose and Scope

This document defines the business rules governing teams within the application.

It covers:

- Team creation
- Team ownership
- Team staff management
- Player profiles and team rosters
- Player membership and transfers
- Team invitations
- Player account linking
- Team information management
- Team deletion and restoration
- Team membership restrictions

These rules define how the application must behave from a business perspective. They are the source of truth for team-related business logic.

Implementation details, such as controllers, services, database queries, Laravel Policies, and validation classes, should follow these rules without redefining them.

### Related Documents

- `authorization.md`: Global roles, permissions, and authorization rules.
- `DATABASE_SCHEMA.md`: Database tables, columns, relationships, and constraints.
- `PROJECT_STATUS.md`: Current implementation progress.
- `AGENTS.md`: Development instructions and project-wide conventions.

---

## 2. Document Status

The status of each rule indicates whether it has been approved or is still a proposal.

- **Accepted:** Confirmed business requirement.
- **Proposed:** Recommended behavior that requires approval.
- **Open:** A decision has not yet been made.

The current team-creation requirements are accepted. Other sections contain proposed rules that must be reviewed before implementation.

---

# 3. Team Creation

The application supports two separate team-creation workflows:

1. Player-initiated team creation.
2. Administrator-initiated team creation.

Both workflows create a team and assign an initial owner, but the person performing the operation is not necessarily the same person who becomes the owner.

## BR-TEAM-001: Player-Initiated Team Creation

**Status: Accepted**

An eligible authenticated player with the global `create team` permission may create a team.

The creator automatically becomes the owner of the newly created team.

Upon successful creation:

- A new record is created in `teams`.
- The creator is added to `team_staff`.
- Their staff role is set to `owner`.
- The creator is recorded in `teams.created_by`.
- Team creation and initial owner assignment must succeed or fail together.

A player is not eligible to create a team if either of the following conditions is true:

1. The user has an existing staff membership record in `team_staff`.
2. The user's linked player profile has an active membership in `team_players`.

The application must check both staff membership and player membership when determining eligibility.

Released or transferred player memberships do not, by themselves, prevent team creation.

A user who is already a team owner, manager, or active roster player cannot create another team.

## BR-TEAM-002: Administrator-Initiated Team Creation

**Status: Accepted**

An authenticated system administrator may create a team through the administrative interface.

Unlike player-initiated creation, the administrator must assign an existing registered user account as the team's owner.

The following rules apply:

- The administrator selects an existing registered user as the owner.
- The selected user must satisfy the team owner eligibility requirements.
- The selected user must not already be affiliated with another team.
- The selected user must not have the system administrator role.
- The administrator is recorded in `teams.created_by`.
- The administrator does not automatically become a team owner, manager, or roster player.
- The selected user is added to `team_staff` with the `owner` role.

Team creation and owner assignment must happen within a single database transaction.

The administrator's ability to create teams does not grant them team membership.

## BR-TEAM-003: Team Owner Eligibility

**Status: Accepted for the admin-initiated creation workflow**

A user selected as the owner during administrator-initiated team creation must:

- Have an existing registered account.
- Not have an existing staff membership in another team.
- Not have an active player membership in another team.
- Not have the system administrator role.

The same affiliation restrictions apply to player-initiated team creation.

The application must verify eligibility using both `team_staff` and `team_players`, rather than checking only one of these tables.

## BR-TEAM-004: Team Name Uniqueness

**Status: Accepted**

Every team must have a unique name.

Team names must be compared after trimming leading and trailing whitespace and using case-insensitive comparison.

For example, the following names must be treated as duplicates:

- `Dhaka United`
- `dhaka united`
- ` DHAKA UNITED `

The application must validate team names before creation or modification.

The database must also protect against duplicate names. Application-level validation alone is not sufficient because multiple requests may attempt to create the same team simultaneously.

A team name must not be empty or consist only of whitespace.

---

# 4. Team Ownership

Ownership represents the highest level of authority within an individual team.

Team ownership is separate from global application roles.

A team owner is represented by a record in `team_staff` with the role `owner`.

## BR-TEAM-005: Required Ownership

**Status: Accepted**

Every active team must have at least one active owner.

A team cannot be left without an owner.

The final active owner cannot:

- Leave the team.
- Be removed from the team.
- Be demoted to manager.
- Transfer ownership without appointing a replacement.

Another eligible owner must be appointed before the current final owner can leave or be removed.

## BR-TEAM-006: Ownership Assignment

**Status: Proposed**

Ownership may be assigned through:

- Player-initiated team creation.
- Administrator-initiated team creation.
- An authorized ownership transfer.

A person receiving ownership must have a registered user account.

The recipient must satisfy the applicable team membership eligibility requirements.

Ownership assignment must update the team's staff membership consistently.

An ownership transfer must not leave the team without an owner at any point in the operation.

## BR-TEAM-007: Number of Owners

**Status: Proposed**

The recommended initial design is to allow exactly one active owner per team.

This provides clear accountability and simplifies:

- Ownership transfers.
- Manager appointments.
- Team deletion.
- Authorization decisions.
- Owner departure.

The database currently allows multiple records with the `owner` role. If the single-owner rule is approved, the application and database design should enforce it.

---

# 5. Team Staff Management

Team staff are registered user accounts responsible for managing a team's operations.

The `team_staff` table stores team-level staff memberships.

Currently supported staff roles:

- `owner`
- `manager`

Global application roles and team-level staff roles are separate concepts.

A global administrator is not automatically a team owner or manager.

## BR-TEAM-008: Staff Membership

**Status: Proposed**

The following rules apply to staff membership:

- Every staff member must have a registered user account.
- A staff member must belong to a specific team.
- A user cannot hold multiple staff roles within the same team simultaneously.
- A user cannot be both an owner and manager of the same team.
- A system administrator cannot become team staff.
- Staff membership must be authorized by the appropriate team-level permissions.

A user may hold only one active team affiliation across the application.

This restriction includes both staff membership and active player membership.

## BR-TEAM-009: Manager Appointment

**Status: Proposed**

A team owner may appoint an eligible registered user as a manager.

A manager appointment must:

- Verify that the selected user has a registered account.
- Verify that the selected user is not a system administrator.
- Verify that the selected user is not already affiliated with another team.
- Create a staff membership with the `manager` role.
- Record the account responsible for the appointment in `team_staff.added_by`.

Managers cannot appoint owners or transfer ownership.

The authority to appoint additional managers must follow the approved authorization matrix.

## BR-TEAM-010: Staff Removal and Departure

**Status: Proposed**

A staff member may leave a team or be removed by an authorized person.

The following restrictions apply:

- The final active owner cannot leave or be removed.
- A replacement owner must be appointed before the final owner leaves.
- Managers cannot remove or demote the owner.
- Only authorized staff may remove other staff members.
- Staff removal must not accidentally affect player roster membership.

Staff departure must update the user's team affiliation so that the user can become eligible for another team when appropriate.

The application must distinguish active staff membership from historical staff membership.

**Database consideration:** The current `team_staff` table has no `membership_status` or `left_at` column. If historical staff records are required, the schema should be extended. Otherwise, the membership record may be deleted when staff membership ends.

---

# 6. Player Profiles and Team Roster Management

Player profiles and registered user accounts are separate entities.

The `players` table represents football players.

The `users` table represents registered application accounts.

A player profile does not require a registered account.

This distinction allows team staff to manage players who do not use the application.

## BR-TEAM-011: Player Profile Creation

**Status: Proposed**

Authorized team staff may create player profiles manually.

A player profile may exist without a linked user account.

Player profile information may include:

- Full name.
- Date of birth.
- Phone number.
- Photo.
- Preferred foot.
- Primary position.

The `players.created_by` field records the registered account responsible for creating the profile.

Creating a player profile does not automatically create a user account.

Creating a player profile also does not automatically establish team membership. Team membership must be created separately through `team_players`.

## BR-TEAM-012: Adding Players to a Team

**Status: Proposed**

Authorized team staff may add eligible player profiles to their team's roster.

When a player is added:

- A membership record is created in `team_players`.
- The membership is associated with the appropriate team and player profile.
- The membership status is set to `active`.
- The joining date is recorded in `joined_at`.
- The account responsible for adding the player is recorded in `added_by`.
- An optional squad number may be assigned.
- The initial member role is `player`, unless an authorized captaincy appointment is made.

A player profile cannot have more than one active team membership simultaneously.

A player who already has an active membership in another team cannot be added to a second team.

## BR-TEAM-013: Player Membership Status

**Status: Proposed**

The `team_players.membership_status` field represents the current state of a player's team membership.

The supported statuses are:

| Status | Meaning |
|---|---|
| `active` | The player currently belongs to the team. |
| `released` | The player has been released from the team. |
| `transferred` | The player's membership ended through a transfer. |

An active membership prevents the linked registered user from creating or joining another team.

Released and transferred memberships do not, by themselves, prevent future team affiliation.

A player membership should retain its historical record when a player is released or transferred.

The `left_at` field should record the date on which an active membership ends.

A released or transferred player must undergo a new membership operation before becoming an active member again.

## BR-TEAM-014: Squad Numbers

**Status: Proposed**

A team may assign squad numbers to its roster players.

A squad number:

- Must be a positive integer when provided.
- May be left unassigned.
- Must be unique among active players within the same team.

A released player's historical membership should not prevent the squad number from being assigned to another active player.

## BR-TEAM-015: Captain and Vice-Captain

**Status: Proposed**

The application supports three player membership roles:

- `player`
- `captain`
- `vice_captain`

These are team roster roles, not global application roles.

Recommended rules:

- A team may have one active captain.
- A team may have one active vice-captain.
- A player must have an active team membership to hold either role.
- A captain cannot simultaneously be the vice-captain.
- Only authorized team staff may appoint or remove captains.
- When a captain or vice-captain leaves the team, their leadership role must be removed.
- A replacement may be appointed by authorized staff.

Captain and vice-captain roles do not grant the same administrative authority as team owners or managers.

---

# 7. Team Invitations

The `team_invitations` table manages invitations sent to registered user accounts.

An invitation is different from manually creating a player profile.

An invitation allows a registered user to join a team through an explicit acceptance process.

## BR-TEAM-016: Sending Team Invitations

**Status: Proposed**

Authorized team staff may invite registered users to join their team.

When an invitation is created:

- The target registered account is recorded in `invited_user_id`.
- The team is recorded in `team_id`.
- The inviting account is recorded in `invited_by`.
- The invitation status is set to `pending`.
- An expiration time is recorded in `expires_at`.

The following restrictions apply:

- A user who is already affiliated with another team cannot be invited.
- A system administrator cannot be invited as a team member.
- Duplicate pending invitations for the same user and team are not allowed.
- Authorized staff may cancel pending invitations.
- Expired invitations cannot be accepted.

## BR-TEAM-017: Accepting Team Invitations

**Status: Proposed**

Only the invited registered user may accept or reject their invitation.

Before accepting an invitation, the application must verify:

- The invitation belongs to the authenticated user.
- The invitation status is `pending`.
- The invitation has not expired.
- The user is not already affiliated with another team.
- The user is not a system administrator.
- The team is active and available for new memberships.

Upon successful acceptance:

- The application must identify or create the appropriate player profile.
- The player profile must be associated with the registered user.
- An active membership record must be created in `team_players`.
- The invitation status must change to `accepted`.
- The response time must be recorded in `responded_at`.

Invitation acceptance and player membership creation must happen atomically.

If the operation fails, the invitation must not be marked as accepted without the corresponding membership.

An invitation may also be rejected, cancelled, or marked as expired according to its status.

---

# 8. Player Account Linking

Player account linking connects an existing player profile to a registered user account.

This feature is necessary because teams may initially create and manage player profiles without requiring those players to register.

The `player_account_link_requests` table manages the account-linking process.

## BR-TEAM-018: Account-Linking Requests

**Status: Proposed**

An account-linking request allows a player profile to be associated with a registered user account.

The request must identify:

- The player profile through `player_id`.
- The registered account through `user_id`.
- The account responsible for initiating the request through `initiated_by`.
- The request status.
- The expiration time.
- The response time, when applicable.

The supported request statuses are:

| Status | Meaning |
|---|---|
| `pending` | Awaiting a response. |
| `accepted` | The account-linking request was approved. |
| `rejected` | The request was rejected. |
| `cancelled` | The request was cancelled. |
| `expired` | The request expired before acceptance. |

An account-linking request does not establish an account relationship until it is accepted.

## BR-TEAM-019: Account-Linking Restrictions

**Status: Proposed**

The following restrictions apply:

- A player profile may be linked to only one registered user account.
- A registered user account may be linked to only one player profile.
- A player profile already linked to another account cannot be linked again.
- An account already linked to another player profile cannot be linked again.
- The registered account holder must explicitly approve the linking request.
- Pending requests do not change the existing player membership or account relationship.

These restrictions are consistent with the unique `user_id` constraint in the `players` table.

## BR-TEAM-020: Eligibility After Account Linking

**Status: Proposed**

Account linking must not bypass the one-team-at-a-time restriction.

If a manually created player profile has an active membership in a team and is subsequently linked to a registered account, that registered account is considered affiliated with the team.

Consequently:

- The linked user cannot create another team.
- The linked user cannot join another team.
- The linked user cannot become staff in another team.
- The linked user cannot accept another team's invitation while the active membership exists.

If the player profile has only released or transferred memberships, those historical memberships do not, by themselves, prevent future team affiliation.

Account linking must verify that the operation does not create an invalid or conflicting team affiliation.

---

# 9. Team Membership Restrictions

This section consolidates the restrictions that apply across team staff, player rosters, invitations, and account linking.

## BR-TEAM-021: One-Team-at-a-Time Restriction

**Status: Accepted for team creation; proposed as a system-wide invariant**

A registered user may have an active affiliation with only one team at a time.

A user is considered affiliated with a team when either condition is true:

1. The user has an active staff membership in `team_staff`.
2. The user is linked to a player profile that has an active membership in `team_players`.

This restriction applies to:

- Creating a team.
- Becoming a team owner.
- Becoming a team manager.
- Joining a team roster.
- Accepting a team invitation.
- Linking a registered account to an actively rostered player profile.

A user must end their existing active team affiliation before becoming affiliated with another team.

Released or transferred player memberships do not count as active affiliations.

The application must enforce this restriction across all relevant operations, not only during team creation.

## BR-TEAM-022: Administrator Membership Restriction

**Status: Accepted**

A system administrator cannot become a member of a team.

This restriction applies to:

- Team ownership.
- Team management.
- Player roster membership through a linked account.
- Invitation acceptance.
- Any other operation that would establish a team affiliation for the administrator's registered account.

An administrator may create teams through the administrative interface and assign eligible registered users as owners.

An administrator's ability to manage the application does not grant team-level membership.

Unlinked player profiles are separate from registered user accounts. The application cannot reliably determine whether an unlinked profile represents a particular administrator, so the restriction is enforced against the registered account identity.

---

# 10. Team Information Management

The `teams` table stores the team's basic information.

The currently supported fields include:

- `name`
- `logo`
- `description`

## BR-TEAM-023: Updating Team Information

**Status: Proposed**

Authorized team staff may update team information according to their assigned permissions.

Recommended rules:

- Owners may update all ordinary team information.
- Managers may update permitted team information.
- Only owners may perform ownership-related operations.
- Team names must remain unique after normalization.
- Updating a team's information must not change its ownership or staff memberships.

The authorization matrix defines the exact capabilities of each staff role.

## BR-TEAM-024: Team Logo

**Status: Proposed**

A team may have a logo.

The logo is optional.

When a logo is uploaded:

- It must satisfy the application's file validation rules.
- The stored file reference must be associated with the correct team.
- Replacing a logo must not affect other team data.
- Removing a logo must leave the team record valid.

---

# 11. Team Lifecycle

The `teams` table contains a `deleted_at` column, indicating that teams may use soft deletion.

Team deletion must be handled carefully because teams may have associated staff, player memberships, invitations, tournament registrations, and match records.

## BR-TEAM-025: Team Deletion

**Status: Proposed**

A team may be deleted only by an authorized person.

Recommended rules:

- Owners may delete their team.
- System administrators may delete teams through the administrative interface.
- Managers cannot delete a team unless explicitly authorized.
- Deleting a team must use soft deletion.
- A deleted team cannot accept new staff memberships, player memberships, or invitations.
- Historical tournament and match records must not be erased merely because the team is deleted.

The application must define what happens to staff memberships, player memberships, and pending invitations when a team is deleted.

## BR-TEAM-026: Team Restoration

**Status: Proposed**

A soft-deleted team may be restored by an authorized system administrator.

Restoration must verify that:

- The team is eligible for restoration.
- Its required ownership conditions can be satisfied.
- No conflicting data prevents restoration.
- The team name remains valid and unique.

Restoring a team must not automatically reactivate former staff or player memberships unless an explicit restoration rule permits it.

---

# 12. Business Invariants

The following conditions must remain true throughout the application's operation.

These invariants apply regardless of which controller, service, or workflow performs the operation.

## BR-TEAM-027: Core Team Invariants

1. Every active team must have at least one active owner.
2. A team cannot lose its final active owner.
3. A user cannot have multiple active staff memberships in the same team.
4. A user cannot be actively affiliated with multiple teams.
5. A system administrator cannot become a team member.
6. A player profile may be linked to at most one registered user account.
7. A registered user account may be linked to at most one player profile.
8. A player profile cannot have multiple active team memberships.
9. Released and transferred player memberships do not count as active affiliations.
10. A player must have an active team membership to hold the captain or vice-captain role.
11. An invitation cannot be accepted more than once.
12. An expired or cancelled invitation cannot be accepted.
13. A pending account-linking request does not establish an account relationship.
14. Team creation and initial owner assignment must be atomic.
15. Invitation acceptance and player membership creation must be atomic.
16. Ownership transfer must not leave a team without an owner.
17. Team deletion must not erase historical match or tournament records.

The application must enforce these invariants consistently across all relevant operations.

Database constraints should be used where appropriate to protect data integrity.

Application-level validation must also handle business rules that cannot be expressed through ordinary database constraints.

Concurrent operations must be handled safely so that two simultaneous requests cannot violate the one-team-at-a-time restriction or create conflicting memberships.

---

# 13. Authorization Reference

Team-level authorization is separate from global application authorization.

The application uses two authorization levels:

### Global Authorization

Global roles and permissions determine what a registered user can do across the application.

Examples include:

- System administration.
- Creating teams.
- Accessing administrative interfaces.

Global roles and permissions are defined in `authorization.md`.

### Team-Level Authorization

Team-level staff roles determine what a user can do within a specific team.

The supported staff roles are:

- `owner`
- `manager`

Roster roles such as `captain` and `vice_captain` represent player responsibilities and do not automatically grant team management authority.

Team-specific authorization must verify that the authenticated user has the appropriate membership and permissions for the specific team being accessed.

A user being an owner or manager of one team does not grant access to another team's management functions.

For the complete permission definitions and authorization matrix, refer to `authorization.md`.

---

# 14. Database Design Considerations

This section records important relationships between the business rules and the current database design.

It does not replace `DATABASE_SCHEMA.md`.

### 14.1 Team Ownership and Staff

The `team_staff` table stores registered user memberships in teams.

The `role` column distinguishes owners from managers.

The `added_by` column records who added a staff member.

The current schema has a unique constraint on `(team_id, user_id)`, preventing duplicate staff records for the same user and team.

However, it does not prevent a user from being assigned to multiple different teams.

The one-team-at-a-time restriction must therefore be enforced separately.

### 14.2 Player Membership

The `team_players` table connects teams to player profiles.

The `membership_status` column distinguishes active, released, and transferred memberships.

The `left_at` column records when a membership ends.

The application must prevent multiple active memberships for the same player profile.

### 14.3 User and Player Relationship

The `players.user_id` column is nullable and unique.

This allows:

- Player profiles without registered accounts.
- Player profiles linked to registered accounts.
- One-to-one account linking.

A user is considered an active roster member only when their linked player profile has an active membership in `team_players`.

### 14.4 Staff Membership History

The current `team_staff` table does not include a membership status or departure timestamp.

If the application needs to preserve staff membership history, the schema should be extended.

Otherwise, staff membership records may be deleted when staff leave.

This decision must be finalized before implementing staff departure and team-switching functionality.

### 14.5 Ownership Constraints

The current schema allows multiple owners within one team because the `role` column supports multiple rows with the value `owner`.

If exactly one active owner is adopted, additional application and database-level safeguards may be necessary.

### 14.6 Concurrency and Data Integrity

Eligibility checks must not rely only on pre-validation performed before a database transaction.

Operations that assign team memberships, transfer ownership, accept invitations, or create teams must protect against concurrent requests.

The implementation should use appropriate database transactions, locking, and constraints to preserve the business invariants.

---

# 15. Open Questions and Pending Decisions

The following decisions must be finalized before implementing the corresponding features.

| ID | Question | Recommended Decision |
|---|---|---|
| OQ-TEAM-001 | Can a team have multiple owners? | Exactly one active owner initially. |
| OQ-TEAM-002 | Can a user own or manage multiple teams? | No, one active team affiliation only. |
| OQ-TEAM-003 | Should former staff membership be retained? | Retain history using a status or `left_at` field. |
| OQ-TEAM-004 | Can managers appoint other managers? | No, owners only. |
| OQ-TEAM-005 | Can managers remove other managers? | No, owners only. |
| OQ-TEAM-006 | Can a player belong to multiple teams simultaneously? | No, one active team membership only. |
| OQ-TEAM-007 | Can a team have multiple captains? | No, one active captain. |
| OQ-TEAM-008 | Can a team have multiple vice-captains? | No, one active vice-captain. |
| OQ-TEAM-009 | Can a player initiate account linking? | Yes, with account-holder confirmation. |
| OQ-TEAM-010 | Should accepting an invitation reuse an existing unlinked player profile? | Yes, when the correct profile can be identified. |
| OQ-TEAM-011 | Who can delete a team? | Owner and authorized system administrators. |
| OQ-TEAM-012 | Who can restore a deleted team? | Authorized system administrators. |
| OQ-TEAM-013 | What happens to memberships after team deletion? | Preserve historical records and prevent new memberships. |
| OQ-TEAM-014 | Can a former owner or manager join another team? | Yes, after their active staff membership ends. |

These are recommendations, not accepted requirements, until explicitly approved.

---

# 16. Implementation Guidance

This document describes business behavior, not a mandatory code structure.

Implementation must follow these principles:

1. Business rules must be enforced consistently across all workflows.
2. Team creation must support both player-initiated and administrator-initiated workflows.
3. Team creation eligibility must check both staff membership and active player membership.
4. The creator and owner must be treated as separate concepts when an administrator creates a team.
5. Global roles must not be confused with team-level staff roles.
6. Player profiles must remain independent of registered user accounts.
7. Account linking must not bypass membership restrictions.
8. Historical membership records must not be confused with active memberships.
9. Ownership and membership changes must preserve data integrity.
10. Tests must verify both successful operations and prohibited operations.

Before implementing any feature, developers and AI coding agents must consult this document and the relevant authorization and database documentation.

If an implementation requirement conflicts with this document, the conflict must be identified and resolved before implementation. Business rules must not be silently changed to accommodate an implementation shortcut.