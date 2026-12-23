-- Run once, when the volume of MySQL is new: the database that the tests of the project erase.
CREATE DATABASE orbel_test;
GRANT ALL ON orbel_test.* TO orbel;
