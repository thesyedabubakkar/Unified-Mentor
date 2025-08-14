import { initializeApp } from "https://www.gstatic.com/firebasejs/12.1.0/firebase-app.js";
import { 
    getAuth, 
    onAuthStateChanged,
    GoogleAuthProvider,
    signInWithPopup,
    signOut
} from "https://www.gstatic.com/firebasejs/12.1.0/firebase-auth.js";
import { getFirestore, doc, setDoc } from "https://www.gstatic.com/firebasejs/12.1.0/firebase-firestore.js";
import { firebaseConfig } from './firebase-config.js';
import { log } from './logger.js';

// Initialize Firebase
const app = initializeApp(firebaseConfig);
const auth = getAuth(app);
const db = getFirestore(app);
const provider = new GoogleAuthProvider();

const googleSignInBtn = document.getElementById('google-signin-btn');

// --- Google Sign-In ---
googleSignInBtn.addEventListener('click', () => {
    signInWithPopup(auth, provider)
        .then((result) => {
            const user = result.user;
            log('info', `User signed in with Google: ${user.displayName}`);
            
            // Add/update user in Firestore
            return setDoc(doc(db, "users", user.uid), {
                email: user.email,
                displayName: user.displayName,
                photoURL: user.photoURL,
                uid: user.uid
            }, { merge: true });

        })
        .then(() => {
            window.location.href = 'dashboard.html';
        })
        .catch((error) => {
            log('error', `Google Sign-In failed: ${error.message}`);
            alert(`Google Sign-In Error: ${error.message}`);
        });
});

// --- Auth State Monitoring ---
onAuthStateChanged(auth, (user) => {
    if (user) {
        // User is signed in, redirect to dashboard if on the index page.
        log('info', `Auth state changed: User ${user.email} is logged in.`);
        if (window.location.pathname === '/index.html' || window.location.pathname === '/') {
            window.location.href = 'dashboard.html';
        }
    } else {
        // User is signed out, redirect to index page if not already there.
        log('info', 'Auth state changed: User is logged out.');
        if (window.location.pathname !== '/index.html' && window.location.pathname !== '/') {
            window.location.href = 'index.html';
        }
    }
});

    }
});