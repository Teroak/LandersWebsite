// Import the functions you need from the SDKs you need
import { initializeApp } from "https://www.gstatic.com/firebasejs/12.13.0/firebase-app.js";
import { getAnalytics } from "https://www.gstatic.com/firebasejs/12.13.0/firebase-analytics.js";
import { getDatabase, ref, set, get, child, onValue, update, remove } from "https://www.gstatic.com/firebasejs/12.13.0/firebase-database.js";
import { getAuth, createUserWithEmailAndPassword, signInWithEmailAndPassword, signOut, onAuthStateChanged } from "https://www.gstatic.com/firebasejs/12.13.0/firebase-auth.js";

// Your web app's Firebase configuration
const firebaseConfig = {
  apiKey: "AIzaSyDR6IaumphSL29erWvRfgzH4qvx0x8N6sE",
  authDomain: "landers2-811e6.firebaseapp.com",
  databaseURL: "https://landers2-811e6-default-rtdb.asia-southeast1.firebasedatabase.app",
  projectId: "landers2-811e6",
  storageBucket: "landers2-811e6.firebasestorage.app",
  messagingSenderId: "348028497267",
  appId: "1:348028497267:web:1feb16359ef5b27877e906",
  measurementId: "G-1R2LH7STQS"
};

// Initialize Firebase
const app = initializeApp(firebaseConfig);
const analytics = getAnalytics(app);

// Initialize Realtime Database and Auth
const database = getDatabase(app);
const auth = getAuth(app);

// Export for use in other files
export { 
    app, analytics,
    database, auth, 
    ref, set, get, child, onValue, update, remove,
    createUserWithEmailAndPassword, signInWithEmailAndPassword, signOut, onAuthStateChanged 
};
