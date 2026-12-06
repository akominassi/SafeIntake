# Test fixtures

These RSA keys exist **only for the automated tests**. They are public, so
never use them for a real organisation. A real organisation key pair is always
generated in the administrator's browser from the Settings page.

- `org-test-private-key.pem`: RSA-4096 key used to encrypt and decrypt test reports.
- `weak-2048-public-key.pem`: RSA-2048 public key, used to check that weak keys are refused.
