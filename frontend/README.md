# NaVe Pavtibook Frontend

Angular-based frontend for NaVe Pavtibook GST-compliant billing system.

## Installation

```bash
cd frontend
npm install
```

## Development

```bash
npm start
# or
ng serve
```

Application will be available at: http://localhost:4200

## Login Credentials

- **Email**: admin@navepavtibook.com
- **Password**: Admin@123

## Features

- Admin Authentication (Login/Signup)
- Dashboard with key metrics
- Invoice management
- Quotation management
- Customer management
- Item/SKU management
- E-Way Bill generation
- Real-time statistics

## Project Structure

```
src/
├── app/
│   ├── components/          # UI Components
│   │   ├── auth/           # Login component
│   │   ├── dashboard/      # Dashboard
│   │   ├── invoice/        # Invoice management
│   │   ├── quotation/      # Quotation management
│   │   ├── customer/       # Customer management
│   │   ├── item/           # Item management
│   │   └── eway-bill/      # E-Way Bill management
│   ├── services/           # API Services
│   ├── guards/             # Route guards
│   ├── models/             # Data models
│   └── interceptors/       # HTTP interceptors
├── assets/                 # Static assets
├── environments/           # Environment configuration
└── styles.css             # Global styles
```

## Available Scripts

- `npm start` - Start development server
- `npm run build` - Build for production
- `npm test` - Run unit tests

## Configuration

API endpoint can be configured in `src/environments/environment.ts`

```typescript
export const environment = {
  production: false,
  apiUrl: 'http://localhost:8000/api'
};
```

## Technologies

- Angular 17
- TypeScript
- Bootstrap 5
- RxJS

## License

© 2024 NaVe Pavtibook. All rights reserved.
