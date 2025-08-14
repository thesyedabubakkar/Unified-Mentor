import { initializeApp } from "https://www.gstatic.com/firebasejs/12.1.0/firebase-app.js";
import { getAuth, onAuthStateChanged } from "https://www.gstatic.com/firebasejs/12.1.0/firebase-auth.js";
import { firebaseConfig } from './firebase-config.js';
import { log } from './logger.js';

// Initialize Firebase
const app = initializeApp(firebaseConfig);
const auth = getAuth(app);

const logoutBtn = document.getElementById('logout-btn');
const profileImg = document.getElementById('profile-img');
const profileName = document.getElementById('profile-name');
const profileEmail = document.getElementById('profile-email');
const profileUid = document.getElementById('profile-uid');

// --- Auth State --- 
onAuthStateChanged(auth, (user) => {
    if (user) {
        log('info', `User is logged in: ${user.email}`);
        profileImg.src = user.photoURL || 'https://via.placeholder.com/100';
        profileName.textContent = user.displayName;
        profileEmail.textContent = user.email;
        profileUid.textContent = user.uid;
    } else {
        log('info', 'User is not logged in, redirecting to index.html');
        window.location.href = 'index.html';
    }
});

// --- Logout ---
logoutBtn.addEventListener('click', () => {
    signOut(auth).catch(error => {
        log('error', `Logout failed: ${error.message}`);
        showToast('Logout failed.', 'danger');
    });
});
