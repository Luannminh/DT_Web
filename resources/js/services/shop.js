import api from './api';

export async function shop(path, { method = 'get', data, signal, params } = {}) {
    const response = await api.request({ url: `/cua-hang/${path}`, method, data, signal, params });
    return response.data;
}

export function requestMessage(error) {
    const data = error.response?.data;
    return Object.values(data?.errors ?? {}).flat()[0] ?? data?.message ?? 'Không thể kết nối. Vui lòng thử lại.';
}
