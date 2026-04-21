import '../css/app.css';
import './rbac-client';

import axios from 'axios';
import Alpine from 'alpinejs';

// Setup Axios default headers (good for CSRF or API tokens later)
window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Start Alpine
window.Alpine = Alpine;
Alpine.start();
