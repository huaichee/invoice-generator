import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path
                fillRule="evenodd"
                clipRule="evenodd"
                d="M5 2h14a1 1 0 0 1 1 1v19l-2-1.5-2 1.5-2-1.5-2 1.5-2-1.5-2 1.5-2-1.5-2 1.5V3a1 1 0 0 1 1-1Zm3 5v1.5h8V7H8Zm0 4v1.5h8V11H8Zm0 4v1.5h5V15H8Z"
            />
        </svg>
    );
}
