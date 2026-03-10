import preset from '../../../../vendor/filament/filament/tailwind.config.preset';

export default {
  presets: [preset],
  content: [
    './app/Filament/**/*.php',
    './resources/views/filament/**/*.blade.php',
    './resources/views/forms/**/*.blade.php',
    './resources/views/tiptap-blocks/**/*.blade.php',
    './vendor/filament/**/*.blade.php',
    './resources/views/livewire/**/*.blade.php',
    './resources/views/livewire/file-manager/*.blade.php',
    './resources/views/components/file-manager/*.blade.php',
    './resources/views/components/file-manager/buttons/*.blade.php',
    './resources/views/components/file-manager/elements/*.blade.php',
    './resources/views/components/**/**/*.blade.php',
  ],
};
