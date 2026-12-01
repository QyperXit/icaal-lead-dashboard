import type { LeadStatus } from './models';

export type Customer = {
    id: number;
    name: string;
    email: string;
    phone: string;
    address: string;
    postcode: string;
};

export type LeadDetails = {
    id: number;
    product: string;
    notes: string | null;
    source: string;
    received_at: string;
    status: LeadStatus;
    customer: Customer;
};
