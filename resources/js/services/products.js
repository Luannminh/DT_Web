import api from './api';

export async function listProducts(signal) {
    if (import.meta.env.DEV && import.meta.env.MODE === 'mock') {
        const { default: products } = await import('../mocks/products.json');
        signal?.throwIfAborted();
        return products;
    }

    const { data } = await api.get('/products', { signal });
    return data;
}
