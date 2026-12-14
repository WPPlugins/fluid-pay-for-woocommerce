# Fluidpay PHP SDK

## Step into container
    `docker compose exec php bash`

## Testing
    `FP_SANDBOX_API_KEY=<sandbox api key> ./vendor/bin/phpunit`

The tests call the sandbox API, and they are skipped when `FP_SANDBOX_API_KEY` is not set.
`FP_SANDBOX_API_URL` overrides the default `https://sandbox.fluidpay.com`.
In Bitbucket Pipelines the key comes from the secured repository variable `FP_SANDBOX_API_KEY`.

## Linting
    Formatting: `./vendor/bin/phpcbf`

    Linting: `./vendor/bin/phpcs`
