# Rights and Authorization Examples

Examples of plugging module pages into the MikoPBX access-control system.

| Module | What it shows |
|--------|---------------|
| [ModuleExampleAcl](ModuleExampleAcl/) | `onAfterACLPrepared()` grants one admin-cabinet page to a ModuleUsersUI role (`UsersUIRoleID<id>`) and leaves another one denied; the page then filters its rows by the caller's access group; ACL cache invalidation; the localhost bypass that makes ACL tests from `127.0.0.1` meaningless. |

## Key points

- The ACL starts from DENY; a module grants, it never needs to deny.
- The component name is the controller's fully-qualified class name.
- The assembled ACL is cached for 24 hours: call `AclProvider::clearCache()` whenever your rules change.
- Requests from `127.0.0.1` skip the ACL check entirely — always verify access from another machine.
- Page access is not row access: filter rows yourself, by the role taken from the JWT.
