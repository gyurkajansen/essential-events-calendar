# Essential Events Calendar

Version: 0.9.1

A simple, clear calendar for WordPress: events with date, time, location, organizer, and recurrence, without tickets or prices.

## Author info
Author: Gyurka Jansen   
Author URI:  https://gyurka.nl/

## Features
* Custom 'Events' post type with title, description (standard editor), image, and summary
* Start date, start time, and end time
* 'All day' option (without times)
* Optional end date for multi-day events
* Categories (optional)

## Shortcode
* `[essential_events_calendar]` with optional:
	- `per_page="5"`: number per page
	- `pagination="no"`: only the first page (e.g. "coming up" on the homepage)
	- `category="music"`, `venue="12"`, `organizer="34"`: filter
	- `image="no"`, `excerpt="no"`, `months="no"`: hide image, summary, or month headings
	- `past="yes"`: past events, newest first

## Todo
* Immediate bugfixes
* (Extra feature) ability to use translations

# Version History

## 0.9.1
* Added setting for categories

## 0.9.0
* Recurrence
* Venues (Locations) and organizers, managed under Events > Venues and Events > Organizers
* Venues: name, address, city, website
* Organizer: name, website
* Event page shows 'This event also takes place on'.

## 0.5.0
* Custom 'Events' post type with title, description (standard editor), image, and summary
* Start date, start time, and end time