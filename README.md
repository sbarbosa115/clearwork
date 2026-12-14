# Clearwork

Proof-of-concept landing page for Clearwork, a consultancy that fixes business problems with software and AI.

## What's here

| Path | What it is |
| --- | --- |
| `site/index.html` | The landing page. Contains the lead form (Netlify form name `lead`). |
| `site/thanks.html` | Fallback thank-you page the form posts to if JavaScript is off. |
| `netlify.toml` | Tells Netlify to publish the `site/` folder with no build step. |

The page is plain HTML, CSS and a little JavaScript. There is nothing to install or build.

## Deploy on Netlify

1. Sign in at [app.netlify.com](https://app.netlify.com) and choose **Add new site → Import an existing project**.
2. Pick **GitHub**, authorize Netlify, and select `sbarbosa115/clearwork`.
3. Leave the build settings as they are. `netlify.toml` already sets the publish directory to `site` and no build command. Production branch: `main`.
4. Click **Deploy**. Every push to `main` redeploys automatically, and pull requests get preview URLs.

### Turn on the lead form

1. In the site dashboard go to **Forms** and click **Enable form detection** (new sites have it off by default).
2. Trigger a new deploy (**Deploys → Trigger deploy → Deploy site**) so Netlify scans the HTML and registers the `lead` form.
3. Submit a test entry on the live site and check it shows up under **Forms → lead**.

### Get emailed when someone fills it in

1. Go to **Site configuration → Notifications → Emails and webhooks** (or **Forms → Form notifications**).
2. Choose **Add notification → Email notification**.
3. Event: **New form submission**, form: **lead**, and enter the address that should receive leads.

Spam is filtered by Netlify plus a hidden honeypot field (`bot-field`).

## Form fields

Each submission includes `intent` (`call` or `waitlist`), `name`, `email`, `company`, `size`, `area`, `message`, and `source` (which button the visitor clicked before the form).

## Previewing locally

Open `site/index.html` in a browser, or run `python3 -m http.server -d site`. The form does not send anything outside Netlify; it shows a "preview version" message instead.

## Custom domain

In Netlify, **Domain management → Add a domain**, then point your DNS at Netlify as instructed. HTTPS is issued automatically.
