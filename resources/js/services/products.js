import api from './api';

export async function listProducts(signal) {
    const { data } = await api.get('/san-pham', { signal });
    return data;
}

export async function getProduct(id, signal) {
    const { data } = await api.get(`/san-pham/${id}`, { signal });
    return data;
}

export async function getProductReviews(id, page, signal) {
    const { data } = await api.get(`/san-pham/${id}/danh-gia`, { params: { page }, signal });
    return data;
}
