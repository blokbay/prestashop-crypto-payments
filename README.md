# Blokbay – Decentralized Crypto Payment Gateway for PrestaShop (USDT, USDC)

> **Decentralized crypto payment gateway** by [Blokbay](https://blokbay.com/crypto-payment-gateway): non-custodial, each payment is settled on the blockchain and goes straight to your own wallet, never to a Blokbay wallet. The 1% fee is withheld in the same transaction.

Accept USDT, USDC, ETH, BTC and SOL. Funds go from the buyer straight to your wallet; Blokbay withholds 1% of each payment, no monthly fee. Full guide: `docs/readme_en.pdf`.

Coins and networks on the Blokbay payment page: USDT and USDC on Ethereum, BNB Smart Chain, Arbitrum, Polygon and Solana; USDC on Base; ETH on Ethereum, Base and Arbitrum; SOL on Solana; Bitcoin from the equivalent of 100 USD. The customer pays from a connected wallet, or by address and QR code from any wallet or exchange, and can change coin and network before paying.

## Install
1. Back office > Modules > Module Manager > **Upload a module** > `blokbay-prestashop.zip` (the folder inside is `blokbay`).
2. Module **Configure** > **Connect with Blokbay**: sign in to Blokbay, confirm your wallet and come back; keys and webhook are set up for you (or start with just a wallet address and an email). Done: skip to step 5. To set the keys by hand instead:
3. Blokbay dashboard > **Payments on your site**: create the **secret key** (shown once), copy the **public key** and the **webhook signing secret**.
4. Module **Configure** > Advanced settings: paste the three values and save. Back in Blokbay set the webhook URL shown in the module page (`https://your-shop/module/blokbay/webhook`) and press **Send a test event** (answer `pong`).
5. Try a small real order. Cart currency: USD, EUR, GBP, CHF, JPY, CAD, AUD, SGD, HKD or AED; the customer pays in crypto at the current exchange rate. For other currencies the option is hidden and the module page shows a notice.

With Composer, from the shop root: `composer require blokbay/prestashop-payment` (installs into `modules/blokbay`), then install the module in Module Manager and continue from step 2.

## Optional chat button (since 1.4.0)
Off by default. At the end of the module's configuration page write your @nickname and turn the button on: your store shows a plain link that opens an end-to-end encrypted chat with you on [Blokbay Chat](https://chat.blokbay.com/). You and your customers sign in with a crypto wallet such as MetaMask: no password, no email, no phone number. No script and no request from your site; never on the cart and checkout pages.

## How it works
The customer chooses **Pay with crypto**. The module creates the order with the state *Awaiting crypto payment (Blokbay)*, creates the payment (`POST /api/v1/payments`, idempotent) and redirects to the Blokbay payment page. The signed webhook `payment.paid` (HMAC SHA-256, constant time, 5 minute tolerance, public key checked, amount checked) moves the order to *Payment accepted* and saves the transaction; `payment.expired` moves an awaiting order to *Canceled*.

## Test mode

In the Blokbay dashboard ([Payments on your site](https://blokbay.com/dashboard/gateway)) turn on Test mode. It is off by default and turns off on its own after 24 hours. While it is on, the payments your site creates are test payments: the payment page says TEST, shows no address or QR code and has a "Simulate payment" button, which sends your site the usual payment.paid webhook with "test": true. No money moves and no fee is charged.

Warning: while test mode is on, real orders on your site can also be marked as paid without any payment. Turn it off before you go back to real sales.

A real payment of 1 USD with USDC on Polygon or Base also stays available, for a few cents of network fee.

## Changelog
- 1.4.0: optional chat button (Blokbay Chat), off by default. Payments are unchanged.
- 1.3.1: the one-click connection can be finished only by the same browser session of the employee who started it.
- 1.3.0: "Connect with Blokbay" in one click (sign in, confirm the wallet, keys and webhook set up for you), wallet-only start with an email, status panel (keys, wallet, payment notifications, last payment), only the coins the account can receive at checkout, help for who has no wallet. Saved keys keep working.
- 1.2.0: updated texts (USDT, USDC, ETH, BTC and SOL; payment from a wallet or an exchange). No change to how the module works.
- 1.1.0: shop currencies USD, EUR, GBP, CHF, JPY, CAD, AUD, SGD, HKD and AED.

License: MIT (see LICENSE).
