# Event Planning Management System

A web-based system designed to assist users in organizing, managing, and tracking different types of events efficiently.

## Project Overview
The Event Planning Management System is a web-based application designed to simplify the planning, organization, and management of events. The system helps users manage different types of events such as weddings, conferences, birthday parties, corporate meetings, and social gatherings.

The system allows event organizers to create events, manage vendors, handle schedules, and track event details efficiently. It reduces manual work and improves coordination between event planners and clients.

This project was developed as part of an academic project to demonstrate the use of web technologies in building a functional management system.


## Objectives

### General Objective
To design and implement a web-based Event Planning Management System that improves efficiency, accuracy, and coordination in event management.

### Specific Objectives
- To allow users to create and manage events online.
- To provide a centralized system for organizing event details.
- To manage vendors and services related to events.
- To improve communication between event organizers and clients.
- To store and retrieve event information using a database.

## Features
- User registration and login
- Event creation and management
- Event scheduling
- Vendor management
- Event details tracking
- Database storage for event records

## Technologies Used
The system was developed using the following technologies:

Frontend:
- HTML
- CSS
- JavaScript

Backend:
- PHP

Database:
- MySQL

Development Environment:
- XAMPP
- Visual Studio Code

Version Control:
- Git and GitHub

## System Requirements
To run this project locally, the following are required:

- XAMPP or any PHP server environment
- Web browser (Chrome, Firefox, Edge)
- Git (optional)

## Project Structure

Eventease
│
├── css/
│   └── style.css
│
├── database/
│   └── event_system.sql
│
├── includes/
│   ├── db_connection.php
│   ├── header.php
│   └── footer.php
│
├── js/
│   └── app.js
│
├── bookings.php
├── clients.php
├── dashboard.php
├── events.php
├── index.php
├── logout.php
├── payments.php
├── reports.php
└── vendors.php

## Installation Guide

1. Download or clone the repository.

2. Copy the project folder into the XAMPP htdocs directory:

C:\xampp\htdocs\

3. Start Apache and MySQL in XAMPP.

4. Create a database in phpMyAdmin.

5. Import the provided SQL database file (if available).

6. Update the database connection file if necessary:

includes/db_connection.php

7. Open your browser and run the system:

http://localhost/Eventease


## Future Improvements
- Online payment integration
- Email notifications for events
- Vendor booking system
- Mobile-friendly interface.
  
