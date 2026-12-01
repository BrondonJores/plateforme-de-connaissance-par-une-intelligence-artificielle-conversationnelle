import './bootstrap';

if (typeof window !== 'undefined' && typeof window.isMetadataHeaderLine !== 'function') {
    window.isMetadataHeaderLine = () => false;
}
