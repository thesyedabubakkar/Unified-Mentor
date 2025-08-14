import { initializeApp } from "https://www.gstatic.com/firebasejs/12.1.0/firebase-app.js";
import { getAuth, onAuthStateChanged, signOut } from "https://www.gstatic.com/firebasejs/12.1.0/firebase-auth.js";
import { getFirestore, collection, addDoc, query, where, onSnapshot, doc, deleteDoc, updateDoc, arrayUnion, getDoc, getDocs } from "https://www.gstatic.com/firebasejs/12.1.0/firebase-firestore.js";
import { firebaseConfig } from './firebase-config.js';
import { log } from './logger.js';

// Initialize Firebase
const app = initializeApp(firebaseConfig);
const auth = getAuth(app);
const db = getFirestore(app);

// --- UI Elements ---
const logoutBtn = document.getElementById('logout-btn');
const welcomeMessage = document.getElementById('welcome-message');
const uploadForm = document.getElementById('upload-form');
const documentList = document.getElementById('document-list');
const shareForm = document.getElementById('share-form');
const editForm = document.getElementById('edit-form');
const shareModal = new bootstrap.Modal(document.getElementById('shareModal'));
const editModal = new bootstrap.Modal(document.getElementById('editModal'));
const sharedWithList = document.getElementById('shared-with-list');
const toastContainer = document.getElementById('toast-container');

let currentUser;
let ownedDocuments = [];
let sharedDocuments = [];
let unsubscribeOwned = () => {};
let unsubscribeShared = () => {};

// --- Toast Notification Function ---
const showToast = (message, type = 'info') => {
    const toastEl = document.createElement('div');
    toastEl.className = `toast align-items-center text-white bg-${type} border-0`;
    toastEl.role = 'alert';
    toastEl.ariaLive = 'assertive';
    toastEl.ariaAtomic = 'true';

    toastEl.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">${message}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    `;
    toastContainer.appendChild(toastEl);
    const toast = new bootstrap.Toast(toastEl, { delay: 3000 });
    toast.show();
};

// --- Auth State --- 
onAuthStateChanged(auth, (user) => {
    if (user) {
        currentUser = user;
        welcomeMessage.textContent = `Welcome, ${user.displayName || user.email}!`;
        setupRealtimeListeners();
    } else {
        currentUser = null;
        window.location.href = 'index.html';
        unsubscribeOwned();
        unsubscribeShared();
    }
});

// --- Logout ---
logoutBtn.addEventListener('click', () => {
    signOut(auth).catch(error => {
        log('error', `Logout failed: ${error.message}`);
        showToast('Logout failed.', 'danger');
    });
});

// --- Real-time Listener Setup ---
function setupRealtimeListeners() {
    if (!currentUser) return;

    // Unsubscribe from previous listeners
    unsubscribeOwned();
    unsubscribeShared();

    const ownedQuery = query(collection(db, 'documents'), where('owner', '==', currentUser.uid));
    unsubscribeOwned = onSnapshot(ownedQuery, (snapshot) => {
        ownedDocuments = snapshot.docs;
        renderDocuments();
    }, (error) => {
        log('error', `Owned docs listener failed: ${error}`)
        showToast('Error loading your documents.', 'danger');
    });

    const sharedQuery = query(collection(db, 'documents'), where('sharedWith', 'array-contains', currentUser.uid));
    unsubscribeShared = onSnapshot(sharedQuery, (snapshot) => {
        sharedDocuments = snapshot.docs;
        renderDocuments();
    }, (error) => {
        log('error', `Shared docs listener failed: ${error}`)
        showToast('Error loading shared documents.', 'danger');
    });
}

// --- Render Documents ---
function renderDocuments() {
    documentList.innerHTML = ''; // Clear list
    const allDocs = [...ownedDocuments, ...sharedDocuments];

    if (allDocs.length === 0) {
        documentList.innerHTML = '<li class="list-group-item">No documents found.</li>';
        return;
    }

    allDocs.forEach(doc => {
        const docData = doc.data();
        const isOwner = docData.owner === currentUser.uid;
        const listItem = document.createElement('li');
        listItem.className = 'list-group-item d-flex justify-content-between align-items-center';
        
        let buttons = `<button class="btn btn-sm btn-outline-primary" data-id="${doc.id}" data-action="view">View</button>`;
        if (isOwner) {
            buttons += `
                <button class="btn btn-sm btn-outline-secondary ms-2" data-id="${doc.id}" data-name="${docData.name}" data-action="edit">Edit</button>
                <button class="btn btn-sm btn-outline-info ms-2" data-id="${doc.id}" data-action="share">Share</button>
                <button class="btn btn-sm btn-outline-danger ms-2" data-id="${doc.id}" data-action="delete">Delete</button>
            `;
        }

        listItem.innerHTML = `
            <span>
                ${docData.name} <small class="text-muted">(${docData.fileName})</small>
                ${!isOwner ? `<span class="badge bg-secondary ms-2">Shared with me</span>` : ''}
            </span>
            <div>${buttons}</div>
        `;
        documentList.appendChild(listItem);
    });
}


// --- Document Upload ---
uploadForm.addEventListener('submit', (e) => {
    e.preventDefault();
    const docName = document.getElementById('doc-name').value;
    const docFile = document.getElementById('doc-file').files[0];
    const uploadButton = uploadForm.querySelector('button[type="submit"]');

    if (!docFile) return showToast('Please select a file.', 'warning');
    if (docFile.size > 1048576) return showToast('File is too large. Max 1MB.', 'warning');

    // Disable button and show progress
    uploadButton.disabled = true;
    uploadButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Uploading...';

    showToast('Uploading document...', 'info');
    const reader = new FileReader();
    reader.readAsDataURL(docFile);
    reader.onload = async () => {
        try {
            await addDoc(collection(db, 'documents'), {
                owner: currentUser.uid,
                name: docName,
                fileName: docFile.name,
                fileType: docFile.type,
                fileContent: reader.result,
                createdAt: new Date(),
                sharedWith: []
            });
            showToast('Document uploaded successfully!', 'success');
            uploadForm.reset();
        } catch (error) {
            log('error', `Upload failed: ${error}`)
            showToast(`Upload failed: ${error.message}`, 'danger');
        } finally {
            // Re-enable button
            uploadButton.disabled = false;
            uploadButton.innerHTML = 'Upload';
        }
    };
    reader.onerror = () => {
        // Re-enable button on file read error
        uploadButton.disabled = false;
        uploadButton.innerHTML = 'Upload';
        showToast('Could not read file.', 'danger');
    }
});

// --- Document Actions (View/Delete/Share/Edit) ---
documentList.addEventListener('click', async (e) => {
    const target = e.target;
    if (target.tagName !== 'BUTTON') return;

    const action = target.dataset.action;
    const docId = target.dataset.id;

    if (action === 'view') {
        const docRef = doc(db, "documents", docId);
        const docSnap = await getDoc(docRef);
        if (docSnap.exists()) {
            const d = docSnap.data();
            const byteChars = atob(d.fileContent.split(',')[1]);
            const byteNums = new Array(byteChars.length);
            for (let i = 0; i < byteChars.length; i++) byteNums[i] = byteChars.charCodeAt(i);
            const byteArray = new Uint8Array(byteNums);
            const blob = new Blob([byteArray], {type: d.fileType});
            window.open(URL.createObjectURL(blob), '_blank');
        }
    } else if (action === 'delete') {
        if (confirm('Are you sure?')) {
            showToast('Deleting document...', 'info');
            try {
                await deleteDoc(doc(db, 'documents', docId));
                showToast('Document deleted.', 'success');
            } catch (error) {
                log('error', `Delete failed: ${error}`)
                showToast(`Delete failed: ${error.message}`, 'danger');
            }
        }
    } else if (action === 'share') {
        document.getElementById('share-doc-id').value = docId;
        shareModal.show();
    } else if (action === 'edit') {
        document.getElementById('edit-doc-id').value = docId;
        document.getElementById('edit-doc-name').value = target.dataset.name;
        editModal.show();
    }
});

// --- Share Form Submit ---
shareForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const email = document.getElementById('share-email').value;
    const docId = document.getElementById('share-doc-id').value;
    if (email === currentUser.email) return showToast("You can't share with yourself.", 'warning');

    showToast('Sharing document...', 'info');
    const q = query(collection(db, "users"), where("email", "==", email));
    try {
        const querySnapshot = await getDocs(q);
        if (querySnapshot.empty) return showToast('User not found.', 'warning');
        
        const userToShareWith = querySnapshot.docs[0].data();
        await updateDoc(doc(db, "documents", docId), { sharedWith: arrayUnion(userToShareWith.uid) });
        
        showToast(`Shared with ${email}!`, 'success');
        shareModal.hide();
        shareForm.reset();
    } catch (error) {
        log('error', `Share failed: ${error}`)
        showToast(`Share failed: ${error.message}`, 'danger');
    }
});

// --- Edit Form Submit ---
editForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const newName = document.getElementById('edit-doc-name').value;
    const docId = document.getElementById('edit-doc-id').value;

    showToast('Renaming document...', 'info');
    try {
        await updateDoc(doc(db, "documents", docId), { name: newName });
        showToast('Document renamed.', 'success');
        editModal.hide();
        editForm.reset();
    } catch (error) {
        log('error', `Rename failed: ${error}`)
        showToast(`Rename failed: ${error.message}`, 'danger');
    }
});