export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type LeadStatusValue =
    | 'new'
    | 'allocated'
    | 'contacted'
    | 'quoted'
    | 'won'
    | 'lost'
    | 'rejected';

export type LeadStatus = { value: LeadStatusValue; label: string };

export type InstallerDetails = {
    id: number;
    business_name: string;
    contact_name: string;
    email: string;
    phone: string;
    address: string;
    postcode: string;
};
