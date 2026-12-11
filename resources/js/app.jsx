import { createRoot } from 'react-dom/client';
import { BrowserRouter } from 'react-router-dom';
import Storefront from './pages/Storefront';

import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap/dist/js/bootstrap.bundle.min.js';

createRoot(document.getElementById('root')).render(
    <BrowserRouter>
        <Storefront />
    </BrowserRouter>,
);
