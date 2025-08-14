# Secure & Share Govt Document with Family Members

**Project Difficulty:** Medium

**Live Demo:** [https://govtshare-80711.web.app/](https://govtshare-80711.web.app/)

## Overview

This project is a digital locker application that allows citizens to store and manage important documents like mark sheets, PAN cards, and passports in a secure digital format. It aims to reduce reliance on physical documents, minimize the risk of loss, and provide a secure platform for sharing documents with family members. The application is built with a modular structure, ensuring it is safe, testable, and maintainable.

## Features

The application provides the following key services:

- **Secure Authentication:** Users can sign in securely using their Google Account.
- **My Profile:** View your user profile information, including your name, email, and profile picture from Google.
- **Upload Documents:** Upload important documents directly into the secure Firestore database. (Note: File size is limited to 1MB per document).
- **Update/Delete Documents:** Users have full control to manage their documents, including deleting them when no longer needed.
- **Share Documents:** Securely share any document with another registered user via their email address.
- **View Shared Documents:** Access and view documents that other users have shared with you.

## Technology Stack

- **Frontend:** HTML, CSS (with Bootstrap 5), JavaScript (ES6 Modules)
- **Backend & Database:** Google Firebase
  - **Firebase Authentication:** For handling Google Sign-In.
  - **Firebase Firestore:** Used as the primary database to store user information and all document data.

## Project Workflow & Execution

1.  **Login:** The user visits the web application and is prompted to sign in with their Google account.
2.  **Dashboard:** After successful authentication, the user is redirected to their dashboard.
3.  **File Operations:** On the dashboard, the user can upload new files, view their existing files, delete files, or share files with others.
4.  **Sharing:** To share a file, the user provides the email address of another registered user. The application then grants view access to that user.
5.  **Viewing:** The user can view any file they own or that has been shared with them. The file will open in a new browser tab.

## Code & Project Structure

The codebase is designed to be modular, safe, testable, and maintainable.

- `index.html`: The landing page for Google Sign-In.
- `dashboard.html`: The main application interface after login.
- `profile.html`: The user's profile page.
- `js/`
  - `auth.js`: Handles all Firebase Authentication logic (Google Sign-In, state monitoring).
  - `app.js`: Contains the core application logic for the dashboard (uploading, loading, deleting, and sharing documents).
  - `firebase-config.js`: Stores the Firebase project configuration.
  - `logger.js`: A simple module for logging actions to the browser console.
  - `profile.js`: Manages the logic for the user profile page.

## Logging

All critical actions (logins, logouts, file uploads, errors, etc.) are logged to the browser's developer console using a custom logging module (`js/logger.js`). This helps in testing and debugging.

## Getting Started Locally

To run this project on your local machine, follow these steps:

1.  **Clone the repository:**
    ```bash
    git clone <your-repo-url>
    ```
2.  **Navigate to the project directory:**
    ```bash
    cd sharegovt
    ```
3.  **Create Firebase Config File:**
    Create a file named `js/firebase-config.js` and add your Firebase project's configuration object:

    ```javascript
    // js/firebase-config.js
    export const firebaseConfig = {
      apiKey: "YOUR_API_KEY",
      authDomain: "YOUR_AUTH_DOMAIN",
      projectId: "YOUR_PROJECT_ID",
      storageBucket: "YOUR_STORAGE_BUCKET",
      messagingSenderId: "YOUR_MESSAGING_SENDER_ID",
      appId: "YOUR_APP_ID"
    };
    ```

4.  **Open `index.html`:**
    Open the `index.html` file in your web browser to start the application.

## Deployment

This project is configured for deployment using **Firebase Hosting**.

To deploy the application, you need the [Firebase CLI](https://firebase.google.com/docs/cli).

1.  **Login to Firebase:**
    ```bash
    firebase login
    ```
2.  **Deploy:**
    ```bash
    firebase deploy --only hosting
    ```

## Submission Requirements

- **Project Code:** The complete source code is maintained in this public GitHub repository.
- **Detail Project Report:** A separate, detailed project report document can be created as per requirements.