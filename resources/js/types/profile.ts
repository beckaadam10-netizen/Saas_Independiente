export interface Experience {
    id: number;
    type: 'work' | 'education';
    title: string;
    organization: string | null;
    started_on: string;
    ended_on: string | null;
    description: string | null;
}

export interface Certification {
    id: number;
    title: string;
    issuer: string | null;
    issued_on: string | null;
    verified: boolean;
    has_file?: boolean;
}

export interface PortfolioItem {
    id: number;
    title: string;
    description: string | null;
    image_url: string;
}

export interface ProfessionalProfile {
    id: number;
    name: string;
    headline: string | null;
    bio: string | null;
    years_experience: number;
    city: string | null;
    is_available: boolean;
    verified: boolean;
    premium?: boolean;
    photo_url: string | null;
    member_since: string;
    specialties: { id: number; name: string }[];
    rating: { avg: number | null; count: number };
    reviews: { rating: number; comment: string | null; author: string; date: string }[];
    cv_highlighted: boolean;
    verification_requested: boolean;
    experiences: Experience[];
    certifications: Certification[];
    portfolio: PortfolioItem[];
}
