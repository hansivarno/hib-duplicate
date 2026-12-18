=== HIB Duplicate ===
Contributors: hansivar
Tags: duplicate page, duplicate post, copy page, draft
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Duplicate pages and posts as drafts. Copy a layout, edit the new draft, or create several drafts from the list screen.

== Description ==

A program page for next season needs the same blocks, photo and categories as this year’s edition. Start from the saved layout and leave the published page available while you work on the next one.

**Features**

* Copy a saved article from the list screen or block editor.
* Choose eligible editorial content types and the title prefix or suffix.
* Control which public fields travel with the draft and keep editorial permissions in place.

**Ways to use it**

* Give the next workshop a new date while retaining the venue map and registration layout.
* Duplicate last year’s festival schedule and add the next year as a title suffix.

**Getting started**

Open HIB Tools → Duplicate and select the editorial content types your team uses. Keep Copy of as the prefix or add a suffix such as 2027. Save your changes. In Posts or Pages, move to a title and select Duplicate to make a draft or Duplicate & Edit to open it. The editor’s document panel also offers Duplicate & Edit. To copy several items, select their checkboxes, choose Duplicate as drafts and apply the action.

Save edits before making a copy. The tool uses the last saved version. If an action is missing, check that the item is editorial, has no password and that your role can read, edit and create this type. Only allow public text fields by name. Review links, form IDs and synced patterns before publishing, since these remain in the copied blocks.

[Read the HIB Duplicate guide](https://www.hansivar.no/hib-duplicate.html#how)

**Privacy**

All features work locally without sharing. See External services for optional, private website sharing.

== External services ==

Website sharing is optional and off by default. Only an administrator who checks the consent box and selects Share once sends the website domain (no URL path), plugin identifier and a random removal key to HIB Tools at plugins.hansivar.no. This lets the developer privately see where this plugin is used. There is no background reporting. The service records the submission time and a hash of the key. It expires after 90 days. To remove it sooner, choose Withdraw and delete submission in this plugin before uninstalling. A withdrawal sends the same three fields to identify your own submission. Uninstalling alone does not contact the service.

[Service terms](https://www.hansivar.no/shop/terms/) · [Privacy policy](https://www.hansivar.no/shop/privacy/)

== Installation ==

1. Install HIB Duplicate from Plugins > Add New Plugin or upload the plugin ZIP.
2. Activate it and open HIB Tools > Duplicate in your dashboard.
3. Review the defaults in the live preview and save your changes.

== Frequently Asked Questions ==

= Does copying a page publish it? =

No. Each copy is a new draft owned by the current editor. Changing its title and text leaves the original intact.

= Will the image be uploaded again? =

When enabled, the featured image points to the same media item. Replacing the featured image on a draft is independent. Editing or deleting the underlying file can affect both pages.

= What happens to protected information? =

Private and password-protected items are skipped. The plugin skips internal keys, edit locks and revision history. Custom fields are opt-in and limited to plain text. Always inspect copied content before you publish.

= What happens if I deactivate or delete the plugin? =

Deactivation keeps your settings. To remove them on deletion, select Erase settings in Plugin preferences and save before deleting the plugin.

== Screenshots ==

1. Duplicate and Duplicate & Edit appear in the WordPress page list.
2. The settings page shows how the new draft title will look.
3. Duplicate & Edit is also available in the block editor sidebar.
4. A newly created draft appears alongside the original page.

== Changelog ==

= 1.0.2 =

* Add optional, private website sharing for site administrators. Sharing is off by default.
* Allow administrators to withdraw submissions or let them expire after 90 days.
* Use WordPress.org updates and keep the settings page focused on this plugin.

= 1.0.1 =

* Use literal translation strings and validate settings before preview and save.
* Improve handling of labels, form attributes, and save confirmations.

= 1.0.0 =

* First public release of HIB Duplicate.
* Copy an existing page into a draft and keep the original layout while you edit the next edition.
* Includes US English and Norwegian Bokmål.

== Upgrade Notice ==

= 1.0.2 =

This edition uses WordPress.org updates. Existing settings and content are preserved when you replace the previous HIB edition in place.

== Credits ==

Developed by Hans Ivar Bendiksen, HIB Tools. The settings panel uses Fraunces and Inter under the SIL Open Font License 1.1. Both license notices are included in the fonts folder.

== Source code ==

The PHP, JavaScript, and CSS are included in this plugin. No build step is required to use it.
