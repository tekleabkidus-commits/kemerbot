# The panel

Eight sections. Screens that belong together are tabs inside one section.

| Section | Screens |
|---|---|
| Home | What needs you, key numbers, recent campaigns |
| Inbox | Chats, person details, quick replies |
| Campaigns | Campaigns · Automations · Calendar · Polls |
| People | People · Audiences · Tracking links |
| Bot | Messages · Menu buttons · Auto replies |
| Rewards | Overview · Promo codes · Withdrawals · Wallets · Setup |
| Reports | Results and growth |
| Settings | General · Delivery · Team · Activity log |

![Home](preview/home.jpg)
![Inbox](preview/inbox.jpg)
![New campaign](preview/campaign.jpg)
![Home on a phone](preview/phone.jpg)

## How it is built

- `app/Filament/Support/Workspace.php` is the only map of the panel. The sidebar, tabs,
  phone bar and search all read it, and each role sees only screens it may open. To add a
  screen, add one line there.
- `public/css/kemerbet.css` holds the whole design: colours for light and dark, spacing,
  components and the Filament skin. It is plain CSS and needs no build step.
- `resources/views/components/kb/` holds the shared pieces: card, stat, badge, avatar,
  chart, Telegram preview, empty state.
- Fonts (Figtree, Noto Sans Ethiopic) and avatars are served from the app. The panel
  loads nothing from other sites.

## Writing for the panel

Say what a thing does in the words a marketer uses. One idea per sentence. No codes,
queue names or internal terms outside Settings → Delivery and Settings → Advanced.

## Invites with and without rewards

- **Settings → Invite friends** shows the Referral button. With **Reward settings → Pay people for inviting friends** off, a tap sends the message "Invite link without rewards"; Balance, Withdraw and History stay hidden and nothing is paid. Switching pay on shows them.
- With **Ask people to join your channel first** off, an invited friend counts as soon as they press Start. The daily limit per person still applies.
- The two launch pictures (`storage/app/private/media/bot-messages/kemerbet-*.jpg`) are part of the code, so a deploy does not erase them. Pictures uploaded in the panel are still lost at a deploy until the app has a storage bucket.
