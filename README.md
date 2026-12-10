# Wave + EDD

Connects Easy Digital Downloads to Wave Apps accounting software.

If you are accepting Stripe payments using EDD's Stripe extension or PayPal Payments using EDD's PayPal Commerce Pro, this EDD extension will move bookkeeping data into your Wave Apps transactions using Wave's GraphQL API. It picks up where free Zapier leaves off, and saves you a ton of manual data-entry.

The Wave + EDD plugin has a settings panel where you can map your downloads and accounts to Wave accounts (in Chart of Accounts).

## Authentication

Wave Apps requires a paid account to acquire OAuth Client keys. (Not paying? Keep reading.) When using OAuth and setting up a Wave Application, the whitelisted redirect URL should look like:

https://yourdomain.com/wp-admin/admin-post.php?action=edd_wave_oauth_callback

(Replace yourdomain.com with your real domain)

It is wise to store API Secrets somewhere other than the WP database. We provide options:

### Client Secret Storage
Alternative storage can be arranged either by 
1) using WP filter hook: ```edd_wave_client_secret``` or
2) defining the ```EDD_WAVE_CLIENT_SECRET``` constant

Unfortunately, non-Wave Apps subscribers must use a Full Access Token for EDD Wave to function. This arrangement can be made more secure by taking advantage of environment variables (using phpdotenv, for example) or filter hook (for AWS Secrets Manager, Vault) to store Wave tokens.

### Full Access Token Storage
Alternative storage can be arranged either by
1) using WP filter hook: ```edd_wave_full_access_token``` or
2) defining the ```EDD_WAVE_FULL_ACCESS_TOKEN``` constant


## Development
Tax, multicurrency, refunds, and fee coverage is minimal so far, so if you'd like to see this developed, get in touch or make a pull request.

Keep in mind that WaveApp does NOT allow for editing already-created transactions using the GraphQL API, and this limits development.

## Before Using
Please review the code. See that best efforts have been made to protect everyone's data. Understand all software comes with risk. Proceed if you consent to the terms of the (included) GNU software license.


