import api from './api';
import type { Formation, HydraResponse } from '../types/Formation';

export default {
    async getAll(page = 1): Promise<HydraResponse<Formation>> {
        const response = await api.get<HydraResponse<Formation>>(`/formations?page=${page}`);
        return response.data;
    },

    async get(id: string | number): Promise<Formation> {
        const response = await api.get<Formation>(`/formations/${id}`);
        return response.data;
    },

    async create(data: Partial<Formation>): Promise<Formation> {
        const response = await api.post<Formation>('/formations', data);
        return response.data;
    },

    async delete(id: number): Promise<void> {
        await api.delete(`/formations/${id}`);
    }
};
