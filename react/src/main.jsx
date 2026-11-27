import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import App from './App.jsx';
import '../../styles/app.bundle.css';
import './style.css';

const rootElement = document.getElementById('root');

if (!rootElement) {
    throw new Error('No se encontró el elemento raíz de React.');
}

createRoot(rootElement).render(
    <StrictMode>
        <App />
    </StrictMode>
);
