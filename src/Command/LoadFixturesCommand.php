<?php

namespace App\Command;

use App\Entity\Studio;
use App\Entity\Testimonial;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:load-fixtures',
    description: 'Load demo data (studios and testimonials)',
)]
class LoadFixturesCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // Clear existing data
        $io->text('Clearing existing studios and testimonials...');
        $this->entityManager->createQuery('DELETE FROM App\Entity\Studio')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Entity\Testimonial')->execute();

        // Create Studios
        $io->text('Creating studios...');
        $studios = [
            [
                'name' => 'Studio A',
                'category' => 'Vocal',
                'description' => 'Studio vocal professionnel avec isolation acoustique optimale et équipement haut de gamme',
                'capacity' => 4,
                'price' => 80,
                'image' => 'https://images.unsplash.com/photo-1598488035139-bdbb2231ce04?w=600&h=400&fit=crop'
            ],
            [
                'name' => 'Studio B',
                'category' => 'Instrumental',
                'description' => 'Espace spacieux pour enregistrements de groupes et orchestres avec acoustique parfaite',
                'capacity' => 10,
                'price' => 120,
                'image' => 'https://images.unsplash.com/photo-1519892300165-cb5542fb47c7?w=600&h=400&fit=crop'
            ],
            [
                'name' => 'Studio C',
                'category' => 'Production',
                'description' => 'Studio de production avec équipement de mixage et mastering de dernière génération',
                'capacity' => 3,
                'price' => 100,
                'image' => 'https://images.unsplash.com/photo-1598653222000-6b7b7a552625?w=600&h=400&fit=crop'
            ],
            [
                'name' => 'Studio D',
                'category' => 'Vocal',
                'description' => 'Cabine intimiste pour enregistrements solo et voix-off professionnelles',
                'capacity' => 2,
                'price' => 60,
                'image' => 'https://images.unsplash.com/photo-1590602847861-f357a9332bbc?w=600&h=400&fit=crop'
            ],
            [
                'name' => 'Studio E',
                'category' => 'Production',
                'description' => 'Suite de mastering avec acoustique calibrée et monitoring de référence',
                'capacity' => 2,
                'price' => 150,
                'image' => 'https://images.unsplash.com/photo-1598653222000-6b7b7a552625?w=600&h=400&fit=crop'
            ],
            [
                'name' => 'Studio F',
                'category' => 'Instrumental',
                'description' => 'Grande salle live pour concerts acoustiques et sessions de groupe',
                'capacity' => 15,
                'price' => 180,
                'image' => 'https://images.unsplash.com/photo-1519892300165-cb5542fb47c7?w=600&h=400&fit=crop'
            ],
        ];

        foreach ($studios as $studioData) {
            $studio = new Studio();
            $studio->setName($studioData['name']);
            $studio->setCategory($studioData['category']);
            $studio->setDescription($studioData['description']);
            $studio->setCapacity($studioData['capacity']);
            $studio->setPrice($studioData['price']);
            $studio->setImage($studioData['image']);

            $this->entityManager->persist($studio);
        }

        // Create Testimonials
        $io->text('Creating testimonials...');
        $testimonials = [
            [
                'name' => 'Sophie Martin',
                'role' => 'Chanteuse',
                'content' => 'Une expérience incroyable ! L\'acoustique du Studio A est parfaite et l\'équipe est très professionnelle.',
                'rating' => 5,
                'avatar' => 'https://i.pravatar.cc/150?img=1',
                'isPublished' => true,
            ],
            [
                'name' => 'Thomas Dubois',
                'role' => 'Producteur',
                'content' => 'Le meilleur studio de Paris ! Le Studio C offre tout le matériel nécessaire pour un mixage de qualité.',
                'rating' => 5,
                'avatar' => 'https://i.pravatar.cc/150?img=2',
                'isPublished' => true,
            ],
            [
                'name' => 'Marie Laurent',
                'role' => 'Musicienne',
                'content' => 'Excellent rapport qualité-prix. Les studios sont bien équipés et le personnel est accueillant.',
                'rating' => 4,
                'avatar' => 'https://i.pravatar.cc/150?img=3',
                'isPublished' => true,
            ],
        ];

        foreach ($testimonials as $testimonialData) {
            $testimonial = new Testimonial();
            $testimonial->setName($testimonialData['name']);
            $testimonial->setRole($testimonialData['role']);
            $testimonial->setContent($testimonialData['content']);
            $testimonial->setRating($testimonialData['rating']);
            $testimonial->setAvatar($testimonialData['avatar']);
            $testimonial->setIsPublished($testimonialData['isPublished']);

            $this->entityManager->persist($testimonial);
        }

        $this->entityManager->flush();

        $io->success('Fixtures loaded successfully!');
        $io->table(
            ['Created'],
            [
                [count($studios) . ' Studios'],
                [count($testimonials) . ' Testimonials'],
            ]
        );

        return Command::SUCCESS;
    }
}
