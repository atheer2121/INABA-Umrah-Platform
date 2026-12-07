# INABA – Umrah by Proxy Management Platform

## Overview

INABA is a graduation project designed to organize and manage Umrah-by-proxy services through an integrated web platform and Android mobile application.

The platform connects requesters, performers, supervisors, and administrators through a centralized backend and relational database.

## Project Components

- **Website:** User-facing pages and administrative dashboards.
- **Mobile Application:** Android application developed with Flutter and Dart.
- **Backend:** PHP services and application business logic.
- **REST API:** JSON-based communication between clients and the server.
- **Database:** MariaDB relational database.

## Technologies

| Component | Technologies |
|-----------|--------------|
| Website | HTML5, CSS3, JavaScript, PHP |
| Mobile | Flutter, Dart |
| Backend | PHP, PDO |
| API | REST API, JSON |
| Database | MariaDB |
| Development | XAMPP |
| Hosting | Hostinger |
| Version Control | Git, GitHub |

## Main Features

- User registration and authentication.
- Role-based access control.
- Beneficiary management.
- Umrah request submission and tracking.
- Performer assignment management.
- Umrah ritual progress tracking.
- Evidence submission and review.
- Notifications.
- Completion certificates.
- Administrative dashboards.

## Project Structure

```text
INABA-PROJECT/
├── api/
├── backend/
├── mobile/
├── website/
├── composer.json
├── composer.lock
├── .gitignore
└── README.md
```


## Database
The documented database contains 19 relational tables.

The production database, private user information, credentials, and database exports are not included in this repository.

## Payment Integration
The current project uses a simulated payment workflow for development and demonstration.

Integration with a real payment gateway is planned for future development.

## Security
The project includes authentication, role-based authorization, and database access through PDO.

Production credentials, signing keys, private uploads, and environment-specific configuration are excluded from version control.

A full production security audit is outside the scope of the completed project validation.

## Deployment
The web platform is hosted on Hostinger.

Website: https://novacore.blog

Local development uses XAMPP and MariaDB.

Deployment requires environment-specific configuration files that are not included in this repository.

## Academic Information
Project: INABA – Umrah by Proxy Management Platform

Institution: Digital Technical College for Girls, Jeddah

Program: Programming and Web Development Technology

Course: Graduation Project – Programming 295

Academic Supervisor: Dr. Muznah Al-Aqla

## Project Team
- Jouri Hani Al-Sharif – Team Leadership and Project Management
- Layan Mohammed Al-Shammari – Database Development
- Atheer Mashhour Al-Bishri – Flutter Mobile Application
- Shujoon Dhaifallah Al-Muqati – Mobile Backend Development
- Amjad Hamad Hazazi – Website Development
- Danah Abdullah Al-Shahri – Website Backend Development

## Notes
This repository is intended for academic documentation and source code review.

Database exports containing real data, private credentials, and generated Android installation packages are not published.

## License
All rights reserved. Educational graduation project.
