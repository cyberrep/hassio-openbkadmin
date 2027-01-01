# OpenBKAdmin Changelog

## [0.7.7] - 2027-01-01

### Home Assistant MQTT Discovery
- Requests `scheduleHADiscovery 5` through the native OpenBeken command API after the device reports the new firmware version, in both individual and mass OTA modes.
- Refreshes device metadata such as the firmware version and configuration URL when the device publishes MQTT Discovery. The command is scheduled only after a confirmed OTA, not for failed or skipped upgrades.
- Logs the command acknowledgement separately; actual MQTT delivery and Home Assistant receipt are not guaranteed. An unconfirmed discovery request does not mark the OTA as failed.
- Does not modify MQTT settings, device flags or existing entity IDs.
- All three new messages translated into the 13 supported languages.
- Preserves 0.7.6 native LN882H OTA, scan range detection, LittleFS backups and five 30-second status checks.
- Synchronizes add-on version, footer, README and changelog.

## [0.7.6] - 2027-01-01

### Network Auto Scan
- Uses the connected Home Assistant LAN subnet and its IPv4 prefix to suggest the scan range instead of the PHP server loopback address.
- Replaces unusable saved ranges in the scan form, keeps valid manually selected ranges and additional ranges, and validates the main scan range before probing.
- Caps automatic suggestions to a /24 on broad networks; a /22 or narrower subnet is supported within the existing 1024-address limit.
- Uses a valid direct web-access or configured OTA IPv4 fallback if the Supervisor network information is unavailable. Local DNS names can be resolved to a single usable IPv4 address where supported.

### LN882H native OTA
- Uses the device-native binary POST /api/ota flow for LN882H instead of the unsupported HTTP-download path.
- Verifies the physical chipset, the cached OTA filename, SDK image header and body size/CRC before upload; requires the device to report the complete byte count before requesting reboot.
- Still verifies the target firmware version after reboot and does not treat a byte count alone as an upgrade.
- Preserves the existing BL602/BL616 and other platform flows, backups and five 30-second checks.
- All new scan and LN882H messages translated into the 13 supported languages.
- Synchronizes version, footer, README and changelog.

## [0.7.5] - 2027-01-01

### OTA server address
- Fixed OTA firmware URLs using localhost, loopback or the internal Home Assistant Supervisor Docker subnet.
- Automatically detects a connected Home Assistant LAN IPv4 address via the Supervisor network API (default role); falls back to a usable direct web-access IPv4 address when the API is unavailable.
- Preserves valid manual IPv4 configuration and supports clearing the field to switch back to automatic detection.
- Stops the OTA workflow when no valid server address is available; validates the OTA port before preparing firmware.
- Translates all new OTA address labels and messages in the 13 supported interface languages.
- Preserves the 0.7.4 LittleFS USTAR backups, five status checks at 30-second intervals and BL602/BL616 native OTA transport.
- Synchronizes add-on version, footer, README and changelog.

## [0.7.4] - 2026-08-27

### OTA reliability
- Increased the post-OTA device status interval from 10 seconds to 30 seconds.
- Keeps a maximum of 5 post-OTA status attempts per device.
- Keeps the initial 30-second reboot wait before status verification starts.

### LittleFS backup TAR
- Reworked LittleFS `.fs.tar` creation so it no longer depends on the unavailable PHP `PharData` class.
- TAR archives are now written directly in standard USTAR format from the files downloaded through OpenBeken's native `/api/lfs/` interface.
- Keeps `autoexec.bat` and the other LittleFS files in the downloadable filesystem backup.
- Adds archive finalization and size validation so an incomplete/empty TAR is not reported as a valid backup.

### Release metadata
- Add-on metadata, README and changelog synchronized to 0.7.4.

## [0.7.3] - 2026-08-27

### Official release OTA hotfix
- Fixed the fatal `Undefined constant __L::DEVICE_UPDATE_OFFICIAL_RELEASE_SELECTED` error after selecting an official OpenBeken firmware release.
- Official-release selection now carries the chosen version into the device-selection/update workflow without depending on the missing translation constant.
- Published as a new add-on version so Home Assistant can detect and install the correction normally.

### Release metadata
- Add-on metadata and README synchronized to 0.7.3.

## [0.7.2] - 2026-08-27

### Official OpenBeken releases
- Added selection of recent official OpenBeken firmware releases on the OTA page.
- Removed the obsolete chipset input from the official-release section.
- Chipset is detected and verified automatically for every selected physical device before OTA; mixed-chipset selections remain supported.
- OpenBKAdmin selects/downloads the appropriate OTA asset for each detected chipset.

### Backup integration
- Continued integration of configuration and LittleFS pre-OTA backups with the firmware update workflow.

## [0.7.1] - 2026-08-27

### Complete multilingual pass for new backup features
- Removed hard-coded Portuguese/English text introduced by the 0.7.0 backup workflow.
- Backups navigation, page title, description, table headings, download labels, delete confirmations, empty state and legacy-backup labels now follow the selected UI language.
- Pre-OTA backup summary, selected-device labels, execution mode, backup errors, chipset/firmware errors and safety-stop messages now follow the selected UI language.
- Added translations for every currently supported OpenBKAdmin UI language: Czech, German, English, Spanish, French, Hebrew, Hungarian, Italian, Dutch, Polish, Brazilian Portuguese, Russian and Traditional Chinese.
- Added a project rule in README: new user-facing OpenBKAdmin features must ship with translations for every supported UI language.

### Release metadata
- Add-on metadata, footer, README and changelog synchronized to 0.7.1.

## [0.7.0] - 2026-08-27

### Complete pre-OTA backups
- Added automatic LittleFS filesystem backup before OTA in addition to the existing OpenBeken configuration `.dmp`.
- Uses OpenBeken's native LittleFS REST interface (`GET /api/lfs/<path>`) to enumerate directories and download every filesystem file.
- Builds a downloadable `.fs.tar` archive containing `autoexec.bat` and other LittleFS files.
- Keeps configuration dump and filesystem TAR together as one timestamped backup set per physical device.
- Keeps only the two newest backup sets per device automatically.
- Backup failures are reported independently for configuration and filesystem, so one successful backup is not hidden by failure of the other.

### Backups page
- Added grouped Configuration and Filesystem downloads by device and timestamp.
- Filesystem TAR can be downloaded directly from OpenBKAdmin.
- Delete removes both files belonging to the selected backup set.
- Older/unmatched backups remain visible separately instead of being silently removed.

### Release metadata
- Add-on metadata, footer, README and changelog synchronized to 0.7.0.

## [0.6.9] - 2026-08-27

### BL602 / BL616 Web App OTA
- Fixed BL602/BL616 native OTA transport by sending the actual cached OTA image bytes to OpenBeken `POST /api/ota`.
- Validates the BL60X OTA header and the exact byte count confirmed by the device before reboot.

## [0.6.7] - 2026-08-27

### Device editor and interface
- Device heading uses `Device ID - Full Name`.
- Full Name and Short Name are separate editable OpenBeken fields.
- Multi-channel devices have a dedicated Channels section.
- Fixed the desktop actions-column stair-step caused by flex table cells.

## [0.6.6] - 2026-08-26

### Device information
- Wi-Fi percentage normalized to 0-100% and runtime display normalized.

## [0.6.5] - 2026-08-26

### Device state and BL OTA
- Corrected ON/OFF state handling using OpenBeken `Status 0` POWER/POWERx.
- Added native BL602/BL616 Web App OTA support.

## [0.6.4] - 2026-08-26

### MQTT discovery
- Aligned discovery with official OpenBeken native MQTT topics and improved Tasmota filtering.

## [0.6.3] - 2026-08-26

### MQTT discovery and Portuguese interface
- Expanded native MQTT discovery and pt-BR translations.

## [0.6.2] - 2026-08-26

### MQTT discovery and interface
- Expanded native OpenBeken MQTT detection and footer version display.

## [0.6.1] - 2026-08-26

### MQTT discovery
- Improved native MQTT discovery and removed redundant SelfUpdate navigation.

## [0.5.8] - 2026-08-26

### Firmware update
- Numeric firmware version in OTA headings and multilingual labels.

## [0.5.7] - 2026-08-26

### OTA safety backup
- Pre-OTA configuration backup and LittleFS/autoexec separation.

## [0.5.6] - 2026-08-26

### Firmware update
- Mass/Individual OTA modes, five verification attempts and `.ota` upload support.

## [0.5.5] - 2026-08-26

### Firmware update
- Full Name and firmware/chipset metadata in update selection/logs.

## [0.5.4] - 2026-08-26

### Firmware update
- Improved state handling, release caching, selected-device summary and branding.
