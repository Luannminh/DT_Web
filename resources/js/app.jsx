import { lazy, Suspense } from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Route, Routes } from 'react-router-dom';
import Storefront from './pages/Storefront';

import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap/dist/js/bootstrap.bundle.min.js';

const Admin = lazy(() => import('./pages/Admin'));

createRoot(document.getElementById('root')).render(
    <BrowserRouter>
        <Routes>
            <Route path="/admin/*" element={(
                <Suspense fallback={<p role="status">Đang tải trang quản trị…</p>}>
                    <Admin />
                </Suspense>
            )} />
            <Route path="*" element={<Storefront />} />
        </Routes>
    </BrowserRouter>,
);
