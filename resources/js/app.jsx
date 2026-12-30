import { createRoot } from 'react-dom/client';
import { BrowserRouter, Route, Routes } from 'react-router-dom';
import Storefront from './pages/Storefront';
import Admin from './pages/Admin';

import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap/dist/js/bootstrap.bundle.min.js';
import { initImageFallback } from './imageFallback';

initImageFallback();

createRoot(document.getElementById('root')).render(
    <BrowserRouter>
        <Routes>
            <Route path="/admin/*" element={<Admin />} />
            <Route path="*" element={<Storefront />} />
        </Routes>
    </BrowserRouter>,
);
